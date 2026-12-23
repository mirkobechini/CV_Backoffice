<?php

namespace App\Models;

use App\Models\Concerns\HasVehicleGroupScoping;
use App\Models\Concerns\RecordsSyncTombstones;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

class Issue extends Model
{
    use HasActivity, HasVehicleGroupScoping, RecordsSyncTombstones, Searchable, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    /**
     * Vocabolario fisso della parte del veicolo coinvolta, per abilitare
     * statistiche sui guasti per parte (prima solo descrizione libera, non
     * aggregabile). Un guasto = una parte sola: se un evento ne coinvolge
     * più di una (es. un incidente), si aprono più guasti collegati allo
     * stesso appuntamento, come già avviene oggi.
     *
     * Solo parti del VEICOLO, mai attrezzature/dispositivi medicali (quelli
     * sono già tracciati a parte con Equipment/EquipmentIssue — es. barella,
     * ossigeno, DAE — un "Impianto sanitario" qui li avrebbe duplicati).
     * Alcune voci sono specifiche per un'ambulanza come VEICOLO (non come
     * dotazione): l'allestimento (il cassone costruito dall'allestitore) e
     * illuminazione/sirena sono componenti del mezzo, non equipaggiamento.
     */
    public const PART_MOTORE = 'Motore';

    public const PART_FRENI = 'Freni';

    public const PART_STERZO = 'Sterzo';

    public const PART_SOSPENSIONI = 'Sospensioni';

    public const PART_TRASMISSIONE = 'Trasmissione/Cambio';

    public const PART_PNEUMATICI = 'Pneumatici';

    public const PART_IMPIANTO_ELETTRICO = 'Impianto elettrico';

    public const PART_ALIMENTAZIONE = 'Alimentazione';

    public const PART_CLIMATIZZAZIONE = 'Climatizzazione';

    public const PART_SCARICO = 'Scarico';

    public const PART_CARROZZERIA = 'Carrozzeria';

    public const PART_VETRI = 'Vetri';

    public const PART_INTERNI_ABITACOLO = 'Interni/Abitacolo';

    public const PART_ALLESTIMENTO = 'Allestimento';

    public const PART_ILLUMINAZIONE_SIRENA = 'Illuminazione/Sirena';

    public const PART_ALTRO = 'Altro';

    public const PARTS = [
        self::PART_MOTORE,
        self::PART_FRENI,
        self::PART_STERZO,
        self::PART_SOSPENSIONI,
        self::PART_TRASMISSIONE,
        self::PART_PNEUMATICI,
        self::PART_IMPIANTO_ELETTRICO,
        self::PART_ALIMENTAZIONE,
        self::PART_CLIMATIZZAZIONE,
        self::PART_SCARICO,
        self::PART_CARROZZERIA,
        self::PART_VETRI,
        self::PART_INTERNI_ABITACOLO,
        self::PART_ALLESTIMENTO,
        self::PART_ILLUMINAZIONE_SIRENA,
        self::PART_ALTRO,
    ];

    /**
     * PARTS in ordine alfabetico, per i select nei form: l'ordine della
     * costante resta quello "logico" sopra (usato anche nel prompt AI del
     * classificatore), solo la visualizzazione va in ordine alfabetico.
     *
     * @return array<int, string>
     */
    public static function sortedParts(): array
    {
        $parts = self::PARTS;
        sort($parts);

        return $parts;
    }

    protected $fillable = [
        'vehicle_id',
        'part',
        'description',
        'notes',
        'status',
        'photo',
        'event_date',
    ];

    protected $casts = [
        'event_date' => 'date',
    ];

    protected $searchable = ['description', 'status'];

    protected $fulltextable = ['description'];

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'in_progress']);
    }

    public function getEventDateFormattedAttribute(): ?string
    {
        return $this->event_date?->format('d/m/Y');
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'open' => 'red',
            'in_progress' => 'yellow',
            'closed' => 'green',
            default => 'blue',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Aperto',
            'in_progress' => 'In lavorazione',
            'closed' => 'Risolto',
            default => $this->status,
        };
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function tires()
    {
        return $this->belongsToMany(Tire::class, 'issue_tire');
    }

    public function maintenanceRecordItems()
    {
        return $this->morphMany(MaintenanceRecordItem::class, 'itemable');
    }

    public function spareParts()
    {
        return $this->hasMany(IssueSparePart::class)->orderByDesc('created_at');
    }

    /**
     * Badge secondario "a colpo d'occhio" per sapere se un guasto "in
     * lavorazione" è fermo in attesa di pezzi: non tocca lo status
     * principale del guasto (resta sempre open/in_progress/closed).
     * Null se non ci sono pezzi ordinati da mostrare.
     */
    public function getSparePartsBadgeAttribute(): ?array
    {
        $ordered = $this->spareParts->filter(fn ($p) => $p->ordered_at !== null);

        if ($ordered->isEmpty()) {
            return null;
        }

        $allArrived = $ordered->every(fn ($p) => $p->arrived_at !== null && ! $p->arrived_at->isFuture());

        return $allArrived
            ? ['label' => __('Pezzi arrivati'), 'color' => 'green']
            : ['label' => __('Pezzi in attesa'), 'color' => 'yellow'];
    }

    public function syncResource(): string
    {
        return 'issues';
    }
}
