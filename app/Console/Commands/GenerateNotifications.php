<?php

namespace App\Console\Commands;

use App\Mail\NotificationDigestMail;
use App\Models\Group;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Services\NotificationBatch;
use App\Services\Notifications\NotificationEventGenerator;
use App\Services\NotificationService;
use App\Services\TelegramNotifier;
use App\Services\TireSeasonService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class GenerateNotifications extends Command
{
    // php artisan app:generate-notifications [--email]
    protected $signature = 'app:generate-notifications {--email : Invia anche email/Telegram automatici per i nuovi eventi}';

    protected $description = 'Genera notifiche in-app per scadenze, guasti, attrezzature e appuntamenti in scadenza';

    /**
     * Le impostazioni di notifica (frequenza, promemoria, tipi di evento) sono
     * personali per account: ogni utente admin/sottocapo viene valutato con
     * le proprie preferenze, non con un'unica configurazione globale.
     */
    public function handle(NotificationEventGenerator $generator, NotificationService $notifications, TireSeasonService $tireSeasonService, TelegramNotifier $telegram): int
    {
        $batch = new NotificationBatch;

        $adminUsers = User::whereHas('groups', function ($q) {
            $q->whereIn('group_user.role', [Group::ROLE_CAPO, Group::ROLE_SOTTOCAPO]);
        })->with('notificationSettings')->get();

        foreach ($adminUsers as $user) {
            $reminderDays = (int) $user->notificationSetting('reminder_days_before', 7);
            // Nessun Auth::user() qui (comando da console): il gruppo va
            // passato esplicitamente, altrimenti ogni query sotto tornerebbe
            // non filtrata e ogni capo/sottocapo verrebbe notificato (anche
            // via email) di guasti/scadenze/attrezzature/appuntamenti di
            // gruppi a cui non appartiene.
            $groupId = $user->activeGroup()?->id;

            if ($user->canView('deadlines') && $user->notificationSetting('notify_on_deadline', true)) {
                $generator->notifyUpcomingDeadlines($user, $groupId, $reminderDays, $notifications, $batch);
                $generator->notifyEscalatedDeadlines($user, $groupId, $notifications, $batch);
            }

            if ($user->notificationSetting('notify_on_issue', true)) {
                if ($user->canView('issues')) {
                    $generator->notifyOpenIssues($user, $groupId, $notifications, $batch);
                }
                if ($user->canView('equipment')) {
                    $generator->notifyOpenEquipmentIssues($user, $groupId, $notifications, $batch);
                }
            }

            if ($user->canView('equipment') && $user->notificationSetting('notify_on_equipment', true)) {
                $generator->notifyExpiringEquipment($user, $groupId, $reminderDays, $notifications, $batch);
                $generator->notifyExpiringCollaudo($user, $groupId, $reminderDays, $notifications, $batch);
            }

            if ($user->notificationSetting('notify_on_maintenance', true)) {
                if ($user->canView('appointments')) {
                    $generator->notifyUpcomingAppointments($user, $groupId, $reminderDays, $notifications, $batch);
                }
                if ($user->canView('equipment')) {
                    $generator->notifyUpcomingEquipmentAppointments($user, $groupId, $reminderDays, $notifications, $batch);
                }
            }

            if ($user->canView('tires') && $user->notificationSetting('notify_on_tire_season', true)) {
                $generator->notifyTireSeasonReminders($user, $groupId, $user->activeGroup(), $tireSeasonService, $notifications, $batch);
            }
        }

        // Invia email/Telegram automatici per i nuovi eventi: un solo
        // messaggio riepilogativo per utente per ogni esecuzione, invece di
        // uno separato per evento (stesso principio già applicato al
        // digest Telegram, audit UX 2026-11-26/2026-11-28).
        if ($this->option('email')) {
            foreach ($batch->emailEventsByUser as $userId => $events) {
                $recipient = NotificationSetting::where('user_id', $userId)->where('key', 'report_email')->value('value');

                if (! $recipient) {
                    continue;
                }

                // Un errore nell'invio dell'email (es. SMTP non configurato,
                // crash nella vista) non deve bloccare le email agli altri
                // destinatari né, soprattutto, impedire al ciclo Telegram sotto
                // di girare: prima di questo try/catch, un'eccezione qui
                // interrompeva l'intero comando, quindi nessun messaggio
                // Telegram veniva mai inviato nello stesso run.
                try {
                    Mail::to($recipient)->send(new NotificationDigestMail($events));
                    $this->info('Sent 1 digest email ('.count($events)." event(s)) to {$recipient}.");
                } catch (Throwable $e) {
                    $this->error("Errore nell'invio email a {$recipient}: {$e->getMessage()}");
                    Log::error("app:generate-notifications: invio email fallito per user_id {$userId} ({$recipient}): {$e->getMessage()}", ['exception' => $e]);
                }
            }

            foreach ($batch->telegramEventsByUser as $userId => $events) {
                $user = $adminUsers->firstWhere('id', $userId);

                if (! $user || ! $telegram->isLinked($user)) {
                    continue;
                }

                $sentCount = $telegram->sendDigest($user, $events);
                $this->info("Sent {$sentCount} Telegram digest message(s) to user {$userId}.");
            }
        }

        $this->info("Generated {$batch->created} notifications.");

        return Command::SUCCESS;
    }
}
