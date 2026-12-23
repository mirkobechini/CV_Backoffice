<?php

namespace App\Models;

use App\Models\Concerns\HasVehicleGroupScoping;
use App\Models\Concerns\RecordsSyncTombstones;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

class Equipment extends Model
{
    use HasActivity, HasVehicleGroupScoping, RecordsSyncTombstones;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public const EXTINGUISHER_AGENT_CO2 = 'co2';

    public const EXTINGUISHER_AGENT_POWDER = 'powder';

    public const CHAIR_TYPE_ELECTRIC = 'electric';

    public const CHAIR_TYPE_MANUAL_2_WHEEL = 'manual_2_wheel';

    public const CHAIR_TYPE_MANUAL_4_WHEEL = 'manual_4_wheel';

    public const CHAIR_TYPE_MANUAL_TRACKS = 'manual_tracks';

    protected $fillable = [
        'vehicle_id',
        'equipment_type_id',
        'name',
        'brand',
        'model',
        'serial_number',
        'identification_number',
        'fabrication_date',
        'revision_date',
        'expiration_date',
        'extinguisher_agent',
        'weight_kg',
        'collaudo_date',
        'next_collaudo_date',
        'chair_type',
        'max_weight_kg',
        'notes',
    ];

    protected $casts = [
        'fabrication_date' => 'date',
        'revision_date' => 'date',
        'expiration_date' => 'date',
        'collaudo_date' => 'date',
        'next_collaudo_date' => 'date',
        'weight_kg' => 'decimal:2',
        'max_weight_kg' => 'decimal:2',
    ];

    /**
     * Attrezzatura visibile per il gruppo indicato: assegnata a un suo
     * veicolo, oppure non assegnata a nessun veicolo (nessun group_id
     * proprio, quindi visibile a tutti) — a differenza di
     * scopeForCurrentUser()/scopeForGroup() di HasVehicleGroupScoping
     * sopra (che escluderebbero anche l'attrezzatura non assegnata).
     * Pattern "non assegnata = condivisa" duplicato in 22 punti del
     * codice prima di questa estrazione (audit qualità 2026-11-25, C1).
     */
    public function scopeVisibleToGroup(Builder $query, ?int $groupId): Builder
    {
        return $query->where(function (Builder $q) use ($groupId) {
            $q->whereDoesntHave('vehicle')
                ->orWhereHas('vehicle', fn (Builder $vq) => $vq->forGroup($groupId));
        });
    }

    public function scopeVisibleToCurrentUser(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereDoesntHave('vehicle')
                ->orWhereHas('vehicle', fn (Builder $vq) => $vq->forCurrentUser());
        });
    }

    public function scopeExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('expiration_date')
            ->where('expiration_date', '<=', Carbon::today()->addDays($days))
            ->orderBy('expiration_date');
    }

    public function scopeCollaudoExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('next_collaudo_date')
            ->where('next_collaudo_date', '<=', Carbon::today()->addDays($days))
            ->orderBy('next_collaudo_date');
    }

    /**
     * Come expiringSoon()/collaudoExpiringSoon() ma unite: un'attrezzatura
     * con revisione e collaudo entra nel risultato se una qualunque delle
     * due scadenze è imminente/scaduta. Usata dove prima si guardava solo
     * expiringSoon(), che ignorava silenziosamente il collaudo.
     */
    public function scopeExpiringSoonOverall(Builder $query, int $days = 30): Builder
    {
        $threshold = Carbon::today()->addDays($days);

        return $query->where(function (Builder $q) use ($threshold) {
            $q->where(fn (Builder $sub) => $sub->whereNotNull('expiration_date')->where('expiration_date', '<=', $threshold))
                ->orWhere(fn (Builder $sub) => $sub->whereNotNull('next_collaudo_date')->where('next_collaudo_date', '<=', $threshold));
        });
    }

    public function getFabricationDateFormattedAttribute(): ?string
    {
        return $this->fabrication_date?->format('m/Y');
    }

    public function getRevisionDateFormattedAttribute(): ?string
    {
        return $this->revision_date?->format('m/Y');
    }

    public function getExpirationDateFormattedAttribute(): ?string
    {
        return $this->expiration_date?->format('m/Y');
    }

    public function getCollaudoDateFormattedAttribute(): ?string
    {
        return $this->collaudo_date?->format('m/Y');
    }

    public function getNextCollaudoDateFormattedAttribute(): ?string
    {
        return $this->next_collaudo_date?->format('m/Y');
    }

    public function getExtinguisherAgentLabelAttribute(): ?string
    {
        return match ($this->extinguisher_agent) {
            self::EXTINGUISHER_AGENT_CO2 => 'CO2',
            self::EXTINGUISHER_AGENT_POWDER => 'Polvere',
            default => null,
        };
    }

    public function getChairTypeLabelAttribute(): ?string
    {
        return match ($this->chair_type) {
            self::CHAIR_TYPE_ELECTRIC => 'Elettrica',
            self::CHAIR_TYPE_MANUAL_2_WHEEL => 'Manuale a 2 ruote',
            self::CHAIR_TYPE_MANUAL_4_WHEEL => 'Manuale a 4 ruote',
            self::CHAIR_TYPE_MANUAL_TRACKS => 'Manuale cingolata',
            default => null,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status_label) {
            'Scaduta' => 'red',
            'In scadenza' => 'yellow',
            'Valida' => 'green',
            default => 'blue',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->expiration_date) {
            return 'N/A';
        }

        $today = now()->startOfDay();
        $expiration = $this->expiration_date->startOfDay();

        if ($expiration->isPast()) {
            return 'Scaduta';
        }

        // $today->diffInDays($expiration), non il contrario: da Carbon 3 il
        // segno dipende dall'ordine (l'oggetto su cui si chiama è il primo
        // termine della sottrazione), e con l'ordine invertito il risultato
        // era negativo per qualunque scadenza futura, quindi sempre <= 30 —
        // il badge "In scadenza" compariva anche a anni di distanza.
        if ($today->diffInDays($expiration) <= 30) {
            return 'In scadenza';
        }

        return 'Valida';
    }

    public function getCollaudoStatusColorAttribute(): string
    {
        return match ($this->collaudo_status_label) {
            'Scaduto' => 'red',
            'In scadenza' => 'yellow',
            'Valido' => 'green',
            default => 'blue',
        };
    }

    public function getCollaudoStatusLabelAttribute(): string
    {
        if (! $this->next_collaudo_date) {
            return 'N/A';
        }

        $today = now()->startOfDay();
        $due = $this->next_collaudo_date->startOfDay();

        if ($due->isPast()) {
            return 'Scaduto';
        }

        if ($today->diffInDays($due) <= 30) {
            return 'In scadenza';
        }

        return 'Valido';
    }

    /**
     * Stato complessivo (usato per filtro/badge nell'elenco): un'attrezzatura
     * come l'estintore ha sia la revisione che il collaudo, due scadenze
     * indipendenti. "Valida" solo se entrambe lo sono; la più urgente delle
     * due vince — altrimenti l'indice segnalava "Valida" anche quando il
     * collaudo era scaduto ma la revisione no (o viceversa).
     */
    public function getOverallStatusLabelAttribute(): string
    {
        $labels = array_filter(
            [$this->status_label, $this->collaudo_status_label],
            fn ($label) => $label !== 'N/A'
        );

        if (empty($labels)) {
            return 'N/A';
        }

        if (in_array('Scaduta', $labels, true) || in_array('Scaduto', $labels, true)) {
            return 'Scaduta';
        }

        if (in_array('In scadenza', $labels, true)) {
            return 'In scadenza';
        }

        return 'Valida';
    }

    public function getOverallStatusColorAttribute(): string
    {
        return match ($this->overall_status_label) {
            'Scaduta' => 'red',
            'In scadenza' => 'yellow',
            'Valida' => 'green',
            default => 'blue',
        };
    }

    /**
     * La più urgente tra revisione e collaudo (quella con data più vicina),
     * per i widget/riepiloghi che mostrano una sola scadenza per riga:
     * senza questo, mostravano sempre expiration_date anche quando era il
     * collaudo, non la revisione, a essere imminente/scaduto.
     */
    public function getNextDueDateAttribute(): ?Carbon
    {
        return collect([$this->expiration_date, $this->next_collaudo_date])
            ->filter()
            ->sort()
            ->first();
    }

    public function getNextDueLabelAttribute(): ?string
    {
        if (! $this->expiration_date) {
            return $this->next_collaudo_date ? 'Collaudo' : null;
        }

        if (! $this->next_collaudo_date) {
            return 'Revisione';
        }

        return $this->expiration_date->lte($this->next_collaudo_date) ? 'Revisione' : 'Collaudo';
    }

    /**
     * Numero di revisioni ordinarie registrate (esclude i collaudi):
     * usato per capire se un estintore ha raggiunto il numero massimo di
     * revisioni previsto dal suo tipo, oltre il quale va sostituito.
     */
    public function getRevisionCountAttribute(): int
    {
        return $this->revisions()->where('kind', EquipmentRevision::KIND_REVISION)->count();
    }

    /**
     * True se il numero di revisioni ha raggiunto (o superato) la soglia
     * di sostituzione configurata sul tipo di attrezzatura (rilevante
     * solo per gli estintori, ma calcolabile per qualunque tipo che
     * abbia impostato max_revisions_before_exchange).
     */
    public function getNeedsExchangeAttribute(): bool
    {
        $threshold = $this->equipmentType?->max_revisions_before_exchange;

        if (! $threshold) {
            return false;
        }

        return $this->revision_count >= $threshold;
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function equipmentType()
    {
        return $this->belongsTo(EquipmentType::class, 'equipment_type_id');
    }

    public function revisions()
    {
        return $this->hasMany(EquipmentRevision::class);
    }

    public function issues()
    {
        return $this->hasMany(EquipmentIssue::class);
    }

    public function maintenanceRecords()
    {
        return $this->belongsToMany(EquipmentMaintenanceRecord::class, 'equipment_maintenance_record_equipment');
    }

    public function syncResource(): string
    {
        return 'equipment';
    }
}
