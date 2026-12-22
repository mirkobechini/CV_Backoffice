<?php

namespace Tests\Feature;

use App\Models\Deadline;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithNotificationFixtures;
use Tests\TestCase;

class GenerateNotificationsDeadlineTest extends TestCase
{
    use InteractsWithNotificationFixtures;
    use RefreshDatabase;

    public function test_generates_notification_for_upcoming_deadline(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_DEADLINE,
            'is_read' => false,
        ]);
    }

    public function test_generates_escalation_notification_for_overdue_unresolved_deadline(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->subDays(10),
            'status' => Deadline::STATUS_EXPIRED,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 1);
        $this->assertStringContainsString('scaduta da', Notification::first()->title);
    }

    public function test_does_not_escalate_deadline_overdue_less_than_threshold(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->subDays(3),
            'status' => Deadline::STATUS_EXPIRED,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_escalation_notification_repeats_each_week_while_unresolved(): void
    {
        // Stessa settimana di ritardo: nessun duplicato (alreadyNotified()).
        $this->travelTo(Carbon::parse('2026-01-01'));
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::parse('2025-12-22'), // 10 giorni di ritardo al 01/01
            'status' => Deadline::STATUS_EXPIRED,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');
        $this->artisan('app:generate-notifications');
        $this->assertDatabaseCount('notifications', 1);

        // Settimana successiva di ritardo (17 giorni): nuovo bucket, nuova notifica.
        $this->travelTo(Carbon::parse('2026-01-08'));
        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_does_not_generate_duplicate_notifications(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');
        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_notification_message_does_not_contain_the_dedup_marker(): void
    {
        // Il marker (es. "#deadline-42") serve solo per alreadyNotified(),
        // ora in colonna propria — non deve più comparire nel testo
        // mostrato all'utente (bug segnalato nell'audit 2026-10-19).
        $this->admin();
        $vehicle = $this->vehicle();
        $deadline = Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_PENDING,
            'is_renewed' => false,
        ]);

        $this->artisan('app:generate-notifications');

        $notification = Notification::first();
        $this->assertStringNotContainsString('#', $notification->message);
        $this->assertSame("#deadline-{$deadline->id}", $notification->marker);
    }

    public function test_ignores_renewed_deadlines(): void
    {
        $this->admin();
        $vehicle = $this->vehicle();
        Deadline::create([
            'vehicle_id' => $vehicle->id,
            'type' => Deadline::TYPE_TAGLIANDO,
            'due_date' => Carbon::today()->addDays(5),
            'status' => Deadline::STATUS_RENEWED,
            'is_renewed' => true,
        ]);

        $this->artisan('app:generate-notifications');

        $this->assertDatabaseCount('notifications', 0);
    }
}
