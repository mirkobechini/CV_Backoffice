<?php

namespace App\Services;

use App\Models\Group;
use App\Models\MaintenanceRecord;
use App\Models\MileageLog;
use App\Models\RecurringTaskCheck;
use App\Models\RecurringTaskSetting;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Attività periodiche definite nel codice: ognuna sa dove si esegue e come
 * capire se è fatta. Quelle "manual" si spuntano a mano, veicolo per veicolo.
 */
class RecurringTaskService
{
    /** @return array<string, array{title: string, icon: string, manual: bool}> */
    public static function definitions(): array
    {
        return [
            'mileage' => ['title' => __('Rileva i km dei mezzi'), 'icon' => 'fa-road', 'manual' => false],
            'wash' => ['title' => __('Lava i mezzi'), 'icon' => 'fa-soap', 'manual' => false],
            'equipment' => ['title' => __('Controlla le attrezzature'), 'icon' => 'fa-toolbox', 'manual' => true],
            'oxygen' => ['title' => __("Controlla l'ossigeno"), 'icon' => 'fa-lungs', 'manual' => true],
            'tire_pressure' => ['title' => __('Controlla la pressione gomme'), 'icon' => 'fa-circle-dot', 'manual' => true],
            'fluids' => ['title' => __('Controlla i livelli'), 'icon' => 'fa-oil-can', 'manual' => true],
        ];
    }

    /** @return array<string, string> */
    public static function periods(): array
    {
        return [
            'weekly' => __('Ogni settimana'),
            'monthly' => __('Ogni mese'),
            'quarterly' => __('Ogni 3 mesi'),
            'semiannual' => __('Ogni 6 mesi'),
            'yearly' => __('Ogni anno'),
        ];
    }

    public function settings(Group $group): Collection
    {
        $saved = RecurringTaskSetting::where('group_id', $group->id)->get()->keyBy('task_key');

        return collect(self::definitions())->map(fn ($def, $key) => $saved->get($key)
            ?? new RecurringTaskSetting(['group_id' => $group->id, 'task_key' => $key, 'enabled' => false, 'period' => 'monthly']));
    }

    /** Stato delle attività attive del gruppo. */
    public function enabled(Group $group): Collection
    {
        return $this->settings($group)->filter->enabled
            ->map(fn (RecurringTaskSetting $s) => $this->status($s));
    }

    public function status(RecurringTaskSetting $s): array
    {
        [$from, $to] = $this->range($s->period);
        $vehicles = $this->vehicles($s);
        $done = $this->doneIds($s, $from, $to);
        $missing = $vehicles->reject(fn (Vehicle $v) => $done->contains($v->id))->values();
        $due = $s->due_days ? $from->copy()->addDays($s->due_days - 1)->min($to) : $to;

        return self::definitions()[$s->task_key] + [
            'key' => $s->task_key,
            'total' => $vehicles->count(),
            'done' => $vehicles->count() - $missing->count(),
            'missing' => $missing,
            'due' => $due,
            'overdue' => $missing->isNotEmpty() && Carbon::today()->gt($due),
            'url' => $this->url($s->task_key),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(string $period): array
    {
        $today = Carbon::today();

        return match ($period) {
            'weekly' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()->startOfDay()],
            'quarterly' => [$today->copy()->startOfQuarter(), $today->copy()->endOfQuarter()->startOfDay()],
            'semiannual' => [
                $today->copy()->month($today->month <= 6 ? 1 : 7)->startOfMonth(),
                $today->copy()->month($today->month <= 6 ? 6 : 12)->endOfMonth()->startOfDay(),
            ],
            'yearly' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()->startOfDay()],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()->startOfDay()],
        };
    }

    public function vehicles(RecurringTaskSetting $s): Collection
    {
        return Vehicle::forGroup($s->group_id)
            ->when($s->task_key === 'oxygen', fn ($q) => $q->whereHas('vehicleType', fn ($t) => $t->where('needs_oxygen_check', true)))
            ->orderBy('internal_code')
            ->get(['id', 'internal_code', 'license_plate']);
    }

    private function doneIds(RecurringTaskSetting $s, Carbon $from, Carbon $to): Collection
    {
        $between = [$from, $to->copy()->endOfDay()];

        return match ($s->task_key) {
            'mileage' => MileageLog::forGroup($s->group_id)->whereBetween('log_date', $between)->pluck('vehicle_id'),
            'wash' => MaintenanceRecord::forGroup($s->group_id)
                ->where('activity_type', MaintenanceRecord::ACTIVITY_WASH)
                ->whereBetween('return_date', $between)
                ->pluck('vehicle_id'),
            default => RecurringTaskCheck::where('group_id', $s->group_id)
                ->where('task_key', $s->task_key)
                ->whereDate('period_start', $from)
                ->pluck('vehicle_id'),
        };
    }

    private function url(string $key): string
    {
        return match ($key) {
            'mileage' => route('admin.mileage-logs.bulk'),
            'wash' => route('admin.maintenance-records.car-washes'),
            default => route('admin.recurring-tasks.show', $key),
        };
    }
}
