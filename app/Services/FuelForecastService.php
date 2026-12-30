<?php

namespace App\Services;

use App\Models\FuelLog;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FuelForecastService
{
    private const MAX_INTERVALS = 6;

    // Usato solo se nessun veicolo del gruppo ha ancora due rifornimenti.
    private const DEFAULT_INTERVAL = 14;

    private const STALE_DAYS = 30;

    /**
     * due: veicoli che hanno superato metà dell'intervallo tipico (probabile serbatoio a metà).
     * stale: veicoli senza rifornimenti da tanto o mai registrati.
     *
     * @return array{due: Collection, stale: Collection}
     */
    public function forecast(int $within = 0): array
    {
        $dates = FuelLog::forCurrentUser()
            ->orderBy('log_date')
            ->get(['vehicle_id', 'log_date'])
            ->groupBy('vehicle_id')
            ->map(fn ($logs) => $logs->pluck('log_date')->unique(fn ($d) => $d->toDateString())->values());

        $own = $dates->map(fn (Collection $d) => $this->interval($d))->filter();
        $fleet = (int) round($own->median() ?? self::DEFAULT_INTERVAL);

        $rows = Vehicle::forCurrentUser()
            ->orderBy('internal_code')
            ->get(['id', 'internal_code', 'license_plate', 'fuel_type'])
            ->map(fn (Vehicle $v) => $this->row($v, $dates->get($v->id)?->last(), $own->get($v->id), $fleet));

        [$stale, $active] = $rows->partition(fn ($r) => $r['stale']);

        return [
            'due' => $active->filter(fn ($r) => $r['days_left'] <= $within)->sortBy('days_left')->values(),
            'stale' => $stale->sortByDesc(fn ($r) => $r['days_since'] ?? PHP_INT_MAX)->values(),
        ];
    }

    private function interval(Collection $dates): ?int
    {
        if ($dates->count() < 2) {
            return null;
        }

        $recent = $dates->slice(-(self::MAX_INTERVALS + 1))->values();

        // Mediana e non media: una pausa lunga (fermo in officina) non sposta la stima.
        return max(1, (int) round($recent->skip(1)
            ->map(fn (Carbon $d, int $i) => $recent[$i - 1]->diffInDays($d))
            ->median()));
    }

    private function row(Vehicle $v, ?Carbon $last, ?int $own, int $fleet): array
    {
        $every = $own ?? $fleet;
        $since = $last ? (int) $last->diffInDays(Carbon::today()) : null;

        return [
            'vehicle' => $v,
            'last' => $last,
            'every' => $every,
            'from_fleet' => $own === null,
            'days_since' => $since,
            'days_left' => $since === null ? null : (int) ceil($every / 2) - $since,
            'stale' => $since === null || $since > max(self::STALE_DAYS, $every * 3),
        ];
    }
}
