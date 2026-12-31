<?php

namespace App\Console\Commands;

use App\Mail\ReportMail;
use App\Models\Deadline;
use App\Models\Equipment;
use App\Models\Issue;
use App\Models\MaintenanceRecord;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\TelegramNotifier;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendSummaryReport extends Command
{
    // Come si chiama il comando da terminale
    // php artisan app:send-summary-report
    protected $signature = 'app:send-summary-report';

    // Descrizione (compare in php artisan list)
    protected $description = 'Invia un report riassuntivo dello stato dei veicoli e delle manutenzioni';

    /**
     * Execute the console command.
     *
     * Il report è personale per account: ogni utente ha una propria email
     * destinataria, frequenza e numero di giorni di preavviso. Il comando
     * viene lanciato ogni giorno dallo scheduler; qui si decide, per ciascun
     * destinatario configurato, se "oggi" è il suo giorno di invio.
     */
    public function handle(TelegramNotifier $telegram)
    {
        $recipientRows = NotificationSetting::where('key', 'report_email')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->get(['user_id', 'value']);

        if ($recipientRows->isEmpty()) {
            // Anche su console: senza questo, uno scheduler che gira senza
            // terminale attaccato (il caso normale in produzione) non lascia
            // alcuna traccia di questo esito, che dall'esterno è indistinguibile
            // da "tutto ok, nessuno doveva ricevere nulla oggi".
            $this->warn('Nessun destinatario configurato. Ogni utente imposta la propria email nelle impostazioni notifiche.');
            Log::warning('app:send-summary-report: nessun destinatario configurato (nessuna NotificationSetting report_email valorizzata).');

            return Command::SUCCESS;
        }

        // Il report è per gruppo: ogni destinatario deve vedere solo i dati
        // del proprio gruppo, quindi qui sotto non si può più precalcolare
        // nulla in blocco per tutti i destinatari (comando da console, senza
        // Auth::user(): senza scoping esplicito per gruppo ogni query
        // tornerebbe i dati di TUTTI i gruppi, inviati via email a chiunque).

        // Frequenza e giorni di preavviso di tutti i destinatari in un'unica
        // query, invece di due query per utente dentro il ciclo sotto.
        $extraSettings = NotificationSetting::whereIn('user_id', $recipientRows->pluck('user_id'))
            ->whereIn('key', ['report_frequency', 'reminder_days_before'])
            ->get(['user_id', 'key', 'value'])
            ->groupBy('user_id');

        $usersById = User::whereIn('id', $recipientRows->pluck('user_id'))
            ->with('groups')
            ->get()
            ->keyBy('id');

        $groupIdByUserId = $usersById->map(fn (User $user) => $user->activeGroup()?->id);

        $today = Carbon::today();
        $sentCount = 0;

        // Parti del report indipendenti dai giorni di preavviso: calcolate
        // una sola volta per gruppo (e riutilizzate se più destinatari
        // condividono lo stesso gruppo), non più per tutti i destinatari
        // indistintamente.
        $perGroupData = [];

        foreach ($recipientRows as $row) {
            $userId = $row->user_id;
            $userSettings = $extraSettings->get($userId, collect());
            $frequency = $userSettings->firstWhere('key', 'report_frequency')?->value ?? 'daily';

            $isSendDay = match ($frequency) {
                'weekly' => $today->isMonday(),
                'monthly' => $today->day === 1,
                default => true, // daily
            };

            if (! $isSendDay) {
                continue;
            }

            // L'intero corpo è in try/catch: senza, un'eccezione nel calcolo
            // dati di UN destinatario (es. un gruppo con dati inattesi)
            // interrompeva l'intero comando prima di raggiungere gli altri
            // destinatari nel ciclo, bloccando l'invio a TUTTI senza lasciare
            // traccia in laravel.log — solo nell'output console, che nessuno
            // legge quando il comando gira via scheduler.
            $report = null;

            try {
                $reminderDays = (int) ($userSettings->firstWhere('key', 'reminder_days_before')?->value ?? 7);
                $groupId = $groupIdByUserId->get($userId);

                // 'reminder_days_before' cambia i dati per-utente anche a parità
                // di gruppo, quindi la cache è per gruppo + giorni di preavviso.
                $cacheKey = ($groupId ?? 'none').':'.$reminderDays;

                if (! isset($perGroupData[$cacheKey])) {
                    $allVehicles = Vehicle::with('vehicleType.equipmentTypes', 'equipment')
                        ->forGroup($groupId)
                        ->get();

                    $vehicleIdsWithOpenIssues = Issue::open()
                        ->forGroup($groupId)
                        ->distinct('vehicle_id')
                        ->pluck('vehicle_id');

                    $perGroupData[$cacheKey] = [
                        'totalVehicles' => $allVehicles->count(),
                        'vehiclesOk' => $allVehicles->reject(fn ($v) => $vehicleIdsWithOpenIssues->contains($v->id))->count(),
                        'openIssues' => Issue::with('vehicle')->forGroup($groupId)->open()->get(),
                        // Filtriamo su automatic_status (calcolato live da data/km), non
                        // sulla colonna status persistita: quest'ultima viene
                        // risincronizzata solo alla creazione/modifica di una scadenza o
                        // visitando l'elenco scadenze (Deadline::syncStatusesFromRules())
                        // — una scadenza il cui due_date passa senza che nessuno la tocchi
                        // resta "in regola" in DB anche se ormai scaduta, e il report
                        // giornaliero non la includeva mai (stesso bug già corretto sulla
                        // dashboard, vedi DashboardController).
                        'expiredDeadlines' => Deadline::with('vehicle.latestMileageLog')
                            ->forGroup($groupId)
                            ->where('is_renewed', false)
                            ->possiblyExpired()
                            ->get()
                            ->filter(fn (Deadline $d) => $d->automatic_status === Deadline::STATUS_EXPIRED)
                            ->sortBy('due_date')
                            ->values(),
                        'upcomingDeadlines' => Deadline::with('vehicle')
                            ->forGroup($groupId)
                            ->upcoming($reminderDays)
                            ->get(),
                        'upcomingAppointments' => MaintenanceRecord::with('vehicle', 'provider', 'items.itemable')
                            ->forGroup($groupId)
                            ->whereNull('return_date')
                            ->where('appointment_date', '>=', today())
                            ->orderBy('appointment_date')
                            ->take(5)
                            ->get(),
                        'incompleteVehicles' => $allVehicles->filter(fn ($v) => ! $v->hasAllRequiredEquipment()),
                        'vehiclesInMaintenance' => MaintenanceRecord::forGroup($groupId)
                            ->whereNull('return_date')
                            ->distinct('vehicle_id')
                            ->count('vehicle_id'),
                        'expiringEquipment' => Equipment::with('vehicle')
                            ->visibleToGroup($groupId)
                            ->expiringSoonOverall($reminderDays)
                            ->get()
                            ->sortBy('next_due_date')
                            ->values(),
                    ];
                }

                $report = new ReportMail($this->visible($perGroupData[$cacheKey], $usersById->get($userId)));

                Mail::to($row->value)->send($report);
                $this->info("Report inviato con successo a {$row->value}!");
                $sentCount++;
            } catch (Throwable $e) {
                $this->error("Errore nell'invio del report a {$row->value}: {$e->getMessage()}");
                Log::error("app:send-summary-report: invio fallito per {$row->value} (user_id {$userId}): {$e->getMessage()}", ['exception' => $e]);
            }

            // Canale indipendente dall'email: se Resend/SMTP non è
            // configurato o fallisce, il report arriva comunque via
            // Telegram a chi ha collegato l'account (stesso pattern di
            // GenerateNotifications, un canale non blocca l'altro).
            $user = $usersById->get($userId);

            if ($report && $user && $telegram->isLinked($user)) {
                try {
                    $telegram->sendDocument(
                        $user,
                        'report-'.$today->format('Y-m-d').'.pdf',
                        $report->renderPdf(),
                        '📋 Report riassuntivo - '.config('app.name')
                    );
                } catch (Throwable $e) {
                    Log::error("app:send-summary-report: invio Telegram fallito per user_id {$userId}: {$e->getMessage()}", ['exception' => $e]);
                }
            }
        }

        if ($sentCount === 0) {
            $this->info('Nessun report da inviare oggi.');
        }

        return Command::SUCCESS;
    }

    /** Svuota le sezioni del report che il destinatario non ha il permesso di vedere. */
    private function visible(array $data, ?User $user): array
    {
        $hidden = [
            'deadlines' => ['expiredDeadlines', 'upcomingDeadlines'],
            'issues' => ['openIssues'],
            'appointments' => ['upcomingAppointments'],
            'equipment' => ['incompleteVehicles', 'expiringEquipment'],
        ];
        foreach ($hidden as $area => $keys) {
            if (($user?->level($area) ?? 'none') === 'none' || ($area !== 'issues' && ! $user->canView($area))) {
                foreach ($keys as $key) {
                    $data[$key] = collect();
                }
            }
        }
        if (! $user?->canView('appointments')) {
            $data['vehiclesInMaintenance'] = 0;
        }

        return $data;
    }
}
