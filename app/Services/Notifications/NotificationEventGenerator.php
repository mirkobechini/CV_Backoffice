<?php

namespace App\Services\Notifications;

use App\Models\Deadline;
use App\Models\Equipment;
use App\Models\EquipmentIssue;
use App\Models\EquipmentMaintenanceRecord;
use App\Models\Group;
use App\Models\Issue;
use App\Models\MaintenanceRecord;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationBatch;
use App\Services\NotificationService;
use App\Services\TireSeasonService;

/**
 * Estratto da App\Console\Commands\GenerateNotifications (limite 400 righe
 * per file, audit qualità 2026-12-22): il comando resta solo l'orchestratore
 * (loop utenti + invio email/Telegram), qui vive la logica di cosa genera
 * ogni singolo tipo di evento.
 */
class NotificationEventGenerator
{
    /**
     * Giorni dopo la data di scadenza (non rinnovata) dopo i quali scatta
     * l'escalation: email/notifica ripetuta ogni ESCALATION_THRESHOLD_DAYS
     * giorni finché il problema non viene risolto, a differenza
     * dell'avviso "in arrivo" (notifyUpcomingDeadlines), inviato una sola
     * volta per scadenza.
     */
    private const ESCALATION_THRESHOLD_DAYS = 7;

    /**
     * Registra la notifica in-app e accoda email/Telegram per questo
     * evento, se non già notificato per lo stesso $marker (vedi
     * alreadyNotified()). Centralizza quello che altrimenti ogni
     * notify*() ripeteva identico.
     */
    private function dispatchEvent(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $url,
        string $marker,
        NotificationService $notifications,
        NotificationBatch $batch,
    ): void {
        if ($this->alreadyNotified($user->id, $type, $marker)) {
            return;
        }

        $notifications->notifyUser($user, $type, $title, $message, $url, $marker);
        $batch->addEmailEvent($user->id, $type, $title, $message, $url);
        // Icona per tipo (stessa mappatura del campanello in-app): senza,
        // scorrendo la chat Telegram era impossibile distinguere a colpo
        // d'occhio un guasto da una scadenza da un appuntamento — tutti i
        // tipi tranne le scadenze scadute erano testo semplice identico
        // (audit UX 2026-11-26).
        $batch->addTelegramEvent($user->id, Notification::iconForType($type).' '.$title, $message);
        $batch->incrementCreated();
    }

    public function notifyUpcomingDeadlines(User $user, ?int $groupId, int $reminderDays, NotificationService $notifications, NotificationBatch $batch): void
    {
        $upcomingDeadlines = Deadline::with('vehicle')
            ->forGroup($groupId)
            ->where('is_renewed', false)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [today(), today()->addDays($reminderDays)])
            ->get();

        foreach ($upcomingDeadlines as $deadline) {
            $vehicleCode = $deadline->vehicle?->internal_code ?? 'N/A';
            $title = "Scadenza in arrivo: {$deadline->type}";
            $message = "Il veicolo {$vehicleCode} ha una scadenza ({$deadline->type}) il {$deadline->due_date?->format('d/m/Y')}.";
            $url = $deadline->vehicle_id ? route('admin.vehicles.show', $deadline->vehicle_id) : null;
            $marker = "#deadline-{$deadline->id}";

            $this->dispatchEvent($user, Notification::TYPE_DEADLINE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Scadenze scadute da almeno ESCALATION_THRESHOLD_DAYS giorni e ancora
     * non rinnovate: a differenza dell'avviso "in arrivo" sopra (una sola
     * notifica per scadenza, mai ripetuta), qui il marker include un
     * "bucket" di ESCALATION_THRESHOLD_DAYS giorni calcolato dal ritardo
     * attuale — cambia ogni settimana di ritardo, quindi alreadyNotified()
     * lascia passare una nuova notifica/email a ogni nuova settimana invece
     * di bloccarla per sempre dopo la prima.
     */
    public function notifyEscalatedDeadlines(User $user, ?int $groupId, NotificationService $notifications, NotificationBatch $batch): void
    {
        $overdueDeadlines = Deadline::with('vehicle')
            ->forGroup($groupId)
            ->where('is_renewed', false)
            ->whereNotNull('due_date')
            ->where('due_date', '<=', today()->subDays(self::ESCALATION_THRESHOLD_DAYS))
            ->get();

        foreach ($overdueDeadlines as $deadline) {
            $daysOverdue = (int) abs(floor(today()->diffInDays($deadline->due_date, false)));
            $bucket = intdiv($daysOverdue, self::ESCALATION_THRESHOLD_DAYS) * self::ESCALATION_THRESHOLD_DAYS;

            $vehicleCode = $deadline->vehicle?->internal_code ?? 'N/A';
            $title = "⚠ Scadenza scaduta da {$daysOverdue} giorni: {$deadline->type}";
            $message = "Il veicolo {$vehicleCode} ha una scadenza ({$deadline->type}) scaduta il {$deadline->due_date?->format('d/m/Y')} e non ancora rinnovata.";
            $url = $deadline->vehicle_id ? route('admin.vehicles.show', $deadline->vehicle_id) : null;
            $marker = "#deadline-escalation-{$deadline->id}-{$bucket}";

            $this->dispatchEvent($user, Notification::TYPE_DEADLINE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    public function notifyOpenIssues(User $user, ?int $groupId, NotificationService $notifications, NotificationBatch $batch): void
    {
        $openIssues = Issue::with('vehicle')
            ->forGroup($groupId)
            ->open()
            ->get();

        foreach ($openIssues as $issue) {
            $vehicleCode = $issue->vehicle?->internal_code ?? 'N/A';
            $title = "Guasto aperto: {$vehicleCode}";
            $message = $issue->description;
            $url = $issue->vehicle_id ? route('admin.vehicles.show', $issue->vehicle_id) : null;
            $marker = "#issue-{$issue->id}";

            $this->dispatchEvent($user, Notification::TYPE_ISSUE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Guasti aperti sulle attrezzature (EquipmentIssue), non solo sui
     * veicoli: stesso trattamento "non assegnata = visibile a tutto il
     * gruppo" già usato per le scadenze di Equipment, perché l'attrezzatura
     * non ha un group_id proprio e non è nemmeno sempre assegnata a un
     * veicolo.
     */
    public function notifyOpenEquipmentIssues(User $user, ?int $groupId, NotificationService $notifications, NotificationBatch $batch): void
    {
        $openEquipmentIssues = EquipmentIssue::with('equipment.vehicle')
            ->open()
            ->visibleToGroup($groupId)
            ->get();

        foreach ($openEquipmentIssues as $issue) {
            $equipmentName = $issue->equipment?->name ?? 'N/A';
            // Senza il veicolo, il messaggio dice COSA si è guastato ma non
            // DOVE (su quale mezzo) — per un'attrezzatura che si muove tra i
            // veicoli (es. un defibrillatore) è l'informazione che serve
            // davvero per intervenire (segnalato da Mirko il 2026-11-26).
            $vehicleCode = $issue->vehicle?->internal_code;
            $title = $vehicleCode
                ? "Guasto attrezzatura aperto: {$equipmentName} ({$vehicleCode})"
                : "Guasto attrezzatura aperto: {$equipmentName}";
            $message = $issue->description;
            $url = route('admin.equipment-issues.show', $issue->id);
            $marker = "#equipment-issue-{$issue->id}";

            $this->dispatchEvent($user, Notification::TYPE_ISSUE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    public function notifyExpiringEquipment(User $user, ?int $groupId, int $reminderDays, NotificationService $notifications, NotificationBatch $batch): void
    {
        $expiringEquipment = Equipment::with('vehicle')
            ->visibleToGroup($groupId)
            ->expiringSoon($reminderDays)
            ->get();

        foreach ($expiringEquipment as $equipment) {
            $vehicleCode = $equipment->vehicle?->internal_code ?? 'N/A';
            $title = "Attrezzatura in scadenza: {$equipment->name}";
            $message = "L'attrezzatura {$equipment->name} del veicolo {$vehicleCode} scade il {$equipment->expiration_date?->format('d/m/Y')}.";
            $url = $equipment->vehicle_id ? route('admin.vehicles.show', $equipment->vehicle_id) : null;
            $marker = "#equipment-{$equipment->id}";

            $this->dispatchEvent($user, Notification::TYPE_EQUIPMENT, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Collaudo (retest idraulico) in scadenza: ciclo separato dalla
     * revisione ordinaria, rilevante solo per gli estintori.
     */
    public function notifyExpiringCollaudo(User $user, ?int $groupId, int $reminderDays, NotificationService $notifications, NotificationBatch $batch): void
    {
        $expiringCollaudo = Equipment::with('vehicle')
            ->visibleToGroup($groupId)
            ->collaudoExpiringSoon($reminderDays)
            ->get();

        foreach ($expiringCollaudo as $equipment) {
            $vehicleCode = $equipment->vehicle?->internal_code ?? 'N/A';
            $title = "Collaudo in scadenza: {$equipment->name}";
            $message = "Il collaudo dell'attrezzatura {$equipment->name} del veicolo {$vehicleCode} scade il {$equipment->next_collaudo_date?->format('d/m/Y')}.";
            $url = $equipment->vehicle_id ? route('admin.vehicles.show', $equipment->vehicle_id) : null;
            $marker = "#equipment-collaudo-{$equipment->id}";

            $this->dispatchEvent($user, Notification::TYPE_EQUIPMENT, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Appuntamenti (officina) in arrivo e non ancora conclusi.
     */
    public function notifyUpcomingAppointments(User $user, ?int $groupId, int $reminderDays, NotificationService $notifications, NotificationBatch $batch): void
    {
        $upcomingAppointments = MaintenanceRecord::with('vehicle')
            ->forGroup($groupId)
            ->whereNull('return_date')
            ->whereNotNull('appointment_date')
            ->whereBetween('appointment_date', [today(), today()->addDays($reminderDays)])
            ->get();

        foreach ($upcomingAppointments as $record) {
            $vehicleCode = $record->vehicle?->internal_code ?? 'N/A';
            $title = "Appuntamento in arrivo: {$vehicleCode}";
            $activitySuffix = $record->activity_type ? " ({$record->activity_type})" : '';
            $message = "Il veicolo {$vehicleCode} ha un appuntamento{$activitySuffix} il {$record->appointment_date?->format('d/m/Y')}.";
            $url = $record->vehicle_id ? route('admin.vehicles.show', $record->vehicle_id) : null;
            $marker = "#maintenance-{$record->id}";

            $this->dispatchEvent($user, Notification::TYPE_MAINTENANCE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Appuntamenti attrezzature (officina/collaudo) in arrivo e non ancora
     * conclusi. Un appuntamento attrezzature può coinvolgerne più di una
     * insieme (es. collaudo di 10 estintori): basta che UNA sia visibile al
     * gruppo (non assegnata, o assegnata a un veicolo del gruppo) perché
     * l'appuntamento lo sia — stesso criterio permissivo già usato
     * nell'elenco appuntamenti attrezzature.
     */
    public function notifyUpcomingEquipmentAppointments(User $user, ?int $groupId, int $reminderDays, NotificationService $notifications, NotificationBatch $batch): void
    {
        $upcomingEquipmentAppointments = EquipmentMaintenanceRecord::with('equipments.vehicle')
            ->whereNull('return_date')
            ->whereNotNull('appointment_date')
            ->whereBetween('appointment_date', [today(), today()->addDays($reminderDays)])
            ->visibleToGroup($groupId)
            ->get();

        foreach ($upcomingEquipmentAppointments as $record) {
            // Un appuntamento con attrezzature di gruppi diversi notifica
            // ciascun gruppo coinvolto: il messaggio deve nominare solo le
            // SUE attrezzature, non anche quelle di un gruppo estraneo
            // (audit funzionale 2026-11-25, D4) — altrimenti il messaggio
            // risulta rumoroso/confuso per chi lo riceve.
            $relevantEquipment = $record->equipments->filter(
                fn (Equipment $e) => ! $e->vehicle || $e->vehicle->group_id === $groupId
            );
            $equipmentNames = $relevantEquipment->isNotEmpty()
                ? $relevantEquipment->pluck('name')->implode(', ')
                : $record->equipments->pluck('name')->implode(', ');
            $equipmentNames = $equipmentNames ?: 'N/A';
            $title = "Appuntamento attrezzature in arrivo: {$equipmentNames}";
            $activitySuffix = $record->activity_type ? " ({$record->activity_type})" : '';
            $message = "Le attrezzature {$equipmentNames} hanno un appuntamento{$activitySuffix} il {$record->appointment_date?->format('d/m/Y')}.";
            $url = route('admin.equipment-maintenance-records.show', $record->id);
            $marker = "#equipment-maintenance-{$record->id}";

            $this->dispatchEvent($user, Notification::TYPE_MAINTENANCE, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Veicoli ancora con la stagionalità di gomme sbagliata dopo la data di
     * cambio del gruppo. Una sola notifica per veicolo per stagione/anno (il
     * marker include anno e stagione attesa): se il veicolo torna in regola
     * e poi risbaglia in una stagione successiva, viene notificato di nuovo.
     */
    public function notifyTireSeasonReminders(User $user, ?int $groupId, ?Group $group, TireSeasonService $tireSeasonService, NotificationService $notifications, NotificationBatch $batch): void
    {
        $expectedSeason = $tireSeasonService->expectedSeasonForGroup($group);
        $seasonLabel = $expectedSeason === 'winter' ? 'invernali' : 'estive';
        $pendingVehicles = $tireSeasonService->pendingVehicles($groupId);

        foreach ($pendingVehicles as $vehicle) {
            $title = "Cambio gomme in ritardo: {$vehicle->internal_code}";
            $message = "Il veicolo {$vehicle->internal_code} non ha ancora montato le gomme {$seasonLabel}.";
            $url = route('admin.vehicles.show', $vehicle->id);
            $marker = "#tire-season-{$vehicle->id}-".today()->year."-{$expectedSeason}";

            $this->dispatchEvent($user, Notification::TYPE_TIRE_SEASON, $title, $message, $url, $marker, $notifications, $batch);
        }
    }

    /**
     * Evita notifiche duplicate per la stessa risorsa e lo stesso utente.
     * Confronto esatto su una colonna indicizzata (user_id, type, marker)
     * invece di un LIKE sul testo del messaggio, non indicizzabile
     * (audit 2026-10-19).
     */
    private function alreadyNotified(int $userId, string $type, string $marker): bool
    {
        return Notification::where('user_id', $userId)
            ->where('type', $type)
            ->where('marker', $marker)
            ->exists();
    }
}
