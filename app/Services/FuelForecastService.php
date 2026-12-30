<?php

namespace App\Services;

use App\Models\FuelLog;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FuelForecastService
{
    private const MIN_DATES = 3;

    private const MAX_INTERVALS = 6;

    /**
     * Veicoli del gruppo attivo con rifornimento previsto entro $within giorni
     * (negativo = in ritardo), dal più urgente.
     *
     * @return Collection<int, array{vehicle: Vehicle, last: Carbon, every: int, days_left: int}>
     */
    public function upcoming(int $within = 3): Collection
    {
        $dates = FuelLog::forCurrentUser()
            ->where('log_date', '>=', Carbon::today()->subYear())
            ->orderBy('log_date')
            ->get(['vehicle_id', 'log_date'])
            ->groupBy('vehicle_id')
            ->map(fn ($logs) => $logs->pluck('log_date')->unique(fn ($d) => $d->toDateString())->values())
            ->filter(fn ($d) => $d->count() >= self::MIN_DATES);

        return Vehicle::forCurrentUser()
            ->whereIn('id', $dates->keys())
            ->get(['id', 'internal_code', 'license_plate'])
            ->map(fn (Vehicle $v) => $this->forecast($v, $dates[$v->id]))
            ->filter(fn ($row) => $row && $row['days_left'] <= $within)
            ->sortBy('days_left')
            ->values();
    }

    private function forecast(Vehicle $v, Collection $dates): ?array
    {
        $recent = $dates->slice(-(self::MAX_INTERVALS + 1))->values();
        // Mediana e non media: una pausa lunga (fermo in officina) non sposta la stima.
        $every = max(1, (int) round($recent->skip(1)
            ->map(fn (Carbon $d, int $i) => $recent[$i - 1]->diffInDays($d))
            ->median()));
        $last = $recent->last();

        // Silenzio molto oltre l'abitudine: mezzo fermo o dati non più registrati.
        if ($last->diffInDays(Carbon::today()) > max(30, $every * 3)) {
            return null;
        }

        return [
            'vehicle' => $v,
            'last' => $last,
            'every' => $every,
            'days_left' => (int) Carbon::today()->diffInDays($last->copy()->addDays($every), false),
        ];
    }
}
