<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

class EquipmentMaintenanceRecord extends Model
{
    use HasActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public const ACTIVITY_REVISIONE = 'Revisione';

    public const ACTIVITY_COLLAUDO = 'Collaudo';

    public const ACTIVITY_RIPARAZIONE = 'Riparazione';

    public const ACTIVITY_SOSTITUZIONE = 'Sostituzione';

    public const ACTIVITY_TYPES = [
        self::ACTIVITY_REVISIONE,
        self::ACTIVITY_COLLAUDO,
        self::ACTIVITY_RIPARAZIONE,
        self::ACTIVITY_SOSTITUZIONE,
        'Altro',
    ];

    protected $fillable = [
        'provider_id',
        'appointment_date',
        'return_date',
        'activity_type',
        'cost',
        'notes',
    ];

    /**
     * @see Equipment::scopeVisibleToGroup() — stesso pattern "non assegnata
     * = condivisa": basta che UNA delle attrezzature collegate sia
     * visibile al gruppo (audit qualità 2026-11-25, C1).
     */
    public function scopeVisibleToGroup(Builder $query, ?int $groupId): Builder
    {
        return $query->whereHas('equipments', fn (Builder $q) => $q->visibleToGroup($groupId));
    }

    public function scopeVisibleToCurrentUser(Builder $query): Builder
    {
        return $query->whereHas('equipments', fn (Builder $q) => $q->visibleToCurrentUser());
    }

    protected $casts = [
        'appointment_date' => 'date',
        'return_date' => 'date',
        'cost' => 'decimal:2',
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Le attrezzature coinvolte: a differenza di un appuntamento veicolo
     * (sempre un solo veicolo), un appuntamento attrezzature può
     * riguardarne più di una insieme (es. collaudo di più estintori dallo
     * stesso fornitore nello stesso giorno).
     */
    public function equipments()
    {
        return $this->belongsToMany(Equipment::class, 'equipment_maintenance_record_equipment')
            ->withPivot('returned_at');
    }

    /**
     * Attrezzature ancora da rientrare — quelle per cui non è stato ancora
     * registrato un rientro individuale (vedi EquipmentMaintenanceCompletionService).
     */
    public function pendingEquipments()
    {
        return $this->equipments->whereNull('pivot.returned_at');
    }

    public function issues()
    {
        return $this->hasMany(EquipmentIssue::class, 'equipment_maintenance_record_id');
    }

    /**
     * Non è una colonna: un appuntamento può coinvolgere più attrezzature,
     * ma nel caso comune (una sola, o più tutte dello stesso veicolo) c'è
     * comunque "il" gruppo proprietario da verificare — tornare sempre
     * null lascerebbe autorizzazione update/delete senza alcun controllo
     * di gruppo anche in quel caso comune (le liste restano filtrate per
     * query, ma l'accesso diretto per id no). Torna il veicolo condiviso
     * solo se le attrezzature collegate (che ne hanno uno) appartengono
     * TUTTE allo stesso veicolo; altrimenti null — stesso comportamento
     * permissivo già usato per l'attrezzatura senza veicolo assegnato,
     * riservato ai casi davvero ambigui (nessuna attrezzatura assegnata, o
     * attrezzature di veicoli diversi).
     */
    public function getVehicleAttribute(): ?Vehicle
    {
        $vehicles = $this->equipments->map(fn (Equipment $e) => $e->vehicle)->filter()->unique('id');

        return $vehicles->count() === 1 ? $vehicles->first() : null;
    }

    /**
     * Gli id dei gruppi reali coinvolti tramite le attrezzature collegate
     * (quelle assegnate a un veicolo), senza il collasso a un singolo
     * veicolo di getVehicleAttribute() sopra. Usato da
     * HasGroupScopedAccess::belongsToUserGroup() per distinguere "nessuna
     * attrezzatura assegnata" (nessun gruppo coinvolto, l'appuntamento
     * resta visibile a tutti, comportamento voluto) da "attrezzature di
     * PIÙ gruppi reali diversi" (ambiguo per getVehicleAttribute(), che
     * torna null in entrambi i casi — ma qui l'accesso non deve diventare
     * universale: va negato a chi non appartiene a nessuno dei gruppi
     * coinvolti). Audit sicurezza 2026-11-25 (A2).
     */
    public function involvedGroupIds(): Collection
    {
        return $this->equipments
            ->map(fn (Equipment $e) => $e->vehicle?->group_id)
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Trova un appuntamento esistente che coinvolge la stessa attrezzatura
     * e si sovrappone all'intervallo [$startDate, $endDate] — stessa logica
     * di MaintenanceRecord::findSchedulingConflict() lato veicolo, qui
     * tramite la relazione equipments() invece di una colonna vehicle_id
     * diretta (audit funzionale 2026-11-25, D2).
     */
    public static function findSchedulingConflict(int $equipmentId, string $startDate, string $endDate, ?int $excludeId = null): ?self
    {
        return static::whereHas('equipments', fn (Builder $q) => $q->where('equipment.id', $equipmentId))
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('appointment_date', '<=', $endDate)
                    ->where(function ($q2) use ($startDate) {
                        $q2->whereNull('return_date')
                            ->orWhere('return_date', '>=', $startDate);
                    });
            })
            ->first();
    }

    public function getAppointmentDateFormattedAttribute(): ?string
    {
        return $this->appointment_date?->format('d/m/Y');
    }

    public function getReturnDateFormattedAttribute(): ?string
    {
        return $this->return_date?->format('d/m/Y');
    }
}
