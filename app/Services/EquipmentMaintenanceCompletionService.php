<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentIssue;
use App\Models\EquipmentMaintenanceRecord;
use App\Models\EquipmentRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EquipmentMaintenanceCompletionService
{
    public function __construct(
        private readonly EquipmentRevisionService $equipmentRevisionService,
    ) {}

    /**
     * Completa un appuntamento attrezzature, anche solo in parte: le
     * attrezzature indicate in $data['completed_equipment_ids'] vengono
     * segnate come rientrate OGGI (registrando la revisione/collaudo se
     * l'appuntamento è di quel tipo), ma l'appuntamento si chiude
     * (return_date impostato) solo quando TUTTE le attrezzature collegate
     * risultano rientrate — altrimenti resta aperto, richiamabile di nuovo
     * più avanti per le rimanenti (es. un estintore su 10 preso per un
     * controllo più lungo, segnalato da Mirko 2026-11-30). Le attrezzature
     * già rientrate in una chiamata precedente non vengono ritoccate: la
     * vista esclude già le loro checkbox dal form, questo è solo un
     * secondo filtro difensivo.
     */
    public function complete(EquipmentMaintenanceRecord $record, array $data): void
    {
        $record->loadMissing('issues', 'equipments');

        DB::transaction(function () use ($record, $data) {
            // Un sì/no indipendente per ciascun guasto collegato
            // (data['resolved_issues'][$issue->id]), non più un'unica
            // scelta per tutti — stesso bug già corretto sul lato veicolo
            // nell'audit 2026-10-19, reintrodotto qui (audit 2026-11-25, B1).
            $record->issues->each(function (EquipmentIssue $issue) use ($data) {
                $resolved = (bool) ($data['resolved_issues'][$issue->id] ?? false);
                $issue->status = $resolved ? 'closed' : 'in_progress';
                $issue->save();
            });

            $this->applyEquipmentUpdates($record, $data['completed_equipment_ids'] ?? []);

            // load() non loadMissing(): la collection equipments in memoria
            // è quella caricata PRIMA di applyEquipmentUpdates() sopra, con
            // i vecchi valori di pivot.returned_at — va ricaricata per
            // vedere gli aggiornamenti appena scritti.
            $record->load('equipments');
            $allReturned = $record->equipments->isEmpty()
                || $record->pendingEquipments()->isEmpty();

            if ($allReturned && ! $record->return_date) {
                $record->return_date = Carbon::today();
                $record->save();
            }
        });
    }

    private function applyEquipmentUpdates(EquipmentMaintenanceRecord $record, array $completedEquipmentIds): void
    {
        if (empty($completedEquipmentIds)) {
            return;
        }

        $kind = match ($record->activity_type) {
            EquipmentMaintenanceRecord::ACTIVITY_REVISIONE => EquipmentRevision::KIND_REVISION,
            EquipmentMaintenanceRecord::ACTIVITY_COLLAUDO => EquipmentRevision::KIND_COLLAUDO,
            default => null,
        };

        $performedDate = Carbon::today();

        $record->equipments
            ->whereIn('id', $completedEquipmentIds)
            // Già segnata rientrata in una chiamata precedente: non la
            // ritocca né le riapplica la revisione una seconda volta.
            ->whereNull('pivot.returned_at')
            ->each(function (Equipment $equipment) use ($record, $kind, $performedDate) {
                // toDateString(): updateExistingPivot() passa per il query
                // builder "grezzo" (non un modello Eloquent con cast), a
                // differenza di EquipmentRevisionService::apply() sotto —
                // una stringa esplicita evita ambiguità nel binding PDO.
                $record->equipments()->updateExistingPivot($equipment->id, ['returned_at' => $performedDate->toDateString()]);

                // Altri tipi di attività (riparazione, sostituzione, altro)
                // non hanno una scadenza periodica da far ripartire: resta
                // comunque segnata come rientrata, solo senza revisione.
                if ($kind) {
                    $this->equipmentRevisionService->apply($equipment, [
                        'kind' => $kind,
                        'performed_date' => $performedDate,
                    ]);
                }
            });
    }
}
