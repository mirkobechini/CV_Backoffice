<?php

namespace Tests\Feature;

use App\Mail\NotificationDigestMail;
use App\Models\Deadline;
use App\Models\Group;
use App\Models\Issue;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Concerns\InteractsWithNotificationFixtures;
use Tests\TestCase;

class GenerateNotificationsDigestTest extends TestCase
{
    use InteractsWithNotificationFixtures;
    use RefreshDatabase;

    public function test_sends_email_when_email_option_and_recipient_configured(): void
    {
        $admin = $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'report_email', 'value' => 'admin@example.com']);

        Mail::fake();

        $this->artisan('app:generate-notifications --email');

        Mail::assertSent(NotificationDigestMail::class, function ($mail) {
            return $mail->hasTo('admin@example.com');
        });
    }

    public function test_batches_multiple_events_into_a_single_digest_email(): void
    {
        // Prima di questo fix: un'email separata per ogni evento, una
        // raffica di N messaggi slegati tra loro per lo stesso giro —
        // stesso problema già risolto per Telegram (audit UX 2026-11-28).
        $admin = $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);
        Issue::create([
            'vehicle_id' => $vehicle->id,
            'description' => 'Motore non parte',
            'status' => 'open',
        ]);
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'report_email', 'value' => 'admin@example.com']);

        Mail::fake();

        $this->artisan('app:generate-notifications --email');

        Mail::assertSent(NotificationDigestMail::class, 1);
        Mail::assertSent(NotificationDigestMail::class, fn ($mail) => count($mail->events) === 2);
    }

    public function test_event_notification_email_renders_without_error_with_the_real_body_text(): void
    {
        // Mail::fake() (usato dal test sopra) non renderizza mai davvero la
        // vista: non avrebbe mai scoperto il bug reale in produzione, dove
        // la proprietà pubblica $message del Mailable veniva sovrascritta
        // da Laravel con l'istanza Illuminate\Mail\Message (riservata per
        // gli allegati inline), e {{ $message }} nella vista crashava con
        // "htmlspecialchars(): ... Message given" invece di mostrare il
        // testo della notifica. Qui si chiama davvero render(), come
        // succede quando il comando prova a inviare l'email sul serio.
        $mail = new NotificationDigestMail([
            ['type' => 'deadline', 'title' => 'Titolo di prova', 'body' => 'Corpo del messaggio di prova', 'url' => 'https://example.com'],
        ]);

        $html = $mail->render();

        $this->assertStringContainsString('Corpo del messaggio di prova', $html);
    }

    public function test_email_failure_does_not_block_telegram_notifications(): void
    {
        // Bug reale: il ciclo email (senza try/catch) girava PRIMA di
        // quello Telegram nello stesso metodo — un'eccezione lì
        // interrompeva l'intero comando, impedendo per sempre al ciclo
        // Telegram sotto di eseguire, anche per destinatari senza alcun
        // problema di configurazione email.
        config(['services.telegram.bot_token' => 'fake-token']);
        Http::fake();
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP non raggiungibile'));

        $admin = $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'report_email', 'value' => 'admin@example.com']);
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'telegram_chat_id', 'value' => '999']);

        $this->artisan('app:generate-notifications --email');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fake-token/sendMessage')
            && str_contains($request->body(), '999'));
    }

    public function test_does_not_send_email_without_email_option(): void
    {
        $admin = $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);
        NotificationSetting::create(['user_id' => $admin->id, 'key' => 'report_email', 'value' => 'admin@example.com']);

        Mail::fake();

        $this->artisan('app:generate-notifications');

        Mail::assertNothingSent();
    }

    public function test_capo_is_not_notified_about_another_groups_deadline(): void
    {
        // Prima del fix le query del comando non erano filtrate per gruppo:
        // un capo/sottocapo veniva notificato (e volendo anche mandato via
        // email) di scadenze/guasti/attrezzature/appuntamenti di QUALSIASI
        // gruppo, non solo del proprio.
        $groupA = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $groupB = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);
        $capoA = User::factory()->create();
        $groupA->addUser($capoA, Group::ROLE_CAPO);
        NotificationSetting::create(['user_id' => $capoA->id, 'key' => 'report_email', 'value' => 'capoA@example.com']);

        $vehicleB = Vehicle::create([
            'license_plate' => 'EF456GH',
            'internal_code' => '0002',
            'brand' => 'Fiat',
            'model' => 'Ducato',
            'immatricolation_date' => Carbon::today()->subYears(2),
            'group_id' => $groupB->id,
        ]);
        Deadline::create([
            'vehicle_id' => $vehicleB->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);

        Mail::fake();

        $this->artisan('app:generate-notifications --email');

        $this->assertDatabaseCount('notifications', 0);
        Mail::assertNothingSent();
    }
}
