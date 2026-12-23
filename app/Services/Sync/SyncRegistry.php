<?php

namespace App\Services\Sync;

use App\Models\Deadline;
use App\Models\Equipment;
use App\Models\Issue;
use App\Models\MaintenanceRecord;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SyncRegistry
{
    private const MODELS = [
        'vehicles' => Vehicle::class,
        'deadlines' => Deadline::class,
        'issues' => Issue::class,
        'equipment' => Equipment::class,
        'maintenance-records' => MaintenanceRecord::class,
    ];

    private const FIELDS = [
        'vehicles' => ['id', 'group_id', 'license_plate', 'internal_code', 'brand_id', 'car_model_id', 'vehicle_type_id', 'fuel_type', 'allowed_fuel_types', 'immatricolation_date', 'warranty_expiration_date', 'vin', 'color', 'seats', 'environmental_class', 'vehicle_category', 'created_at', 'updated_at'],
        'deadlines' => ['id', 'vehicle_id', 'type', 'due_date', 'status', 'is_renewed', 'renews_deadline_id', 'interval_km', 'last_mileage', 'interval_days', 'insurance_company', 'insurance_policy_number', 'notes', 'created_at', 'updated_at'],
        'issues' => ['id', 'vehicle_id', 'part', 'description', 'notes', 'status', 'event_date', 'created_at', 'updated_at'],
        'equipment' => ['id', 'vehicle_id', 'equipment_type_id', 'name', 'brand', 'model', 'serial_number', 'identification_number', 'fabrication_date', 'revision_date', 'expiration_date', 'collaudo_date', 'next_collaudo_date', 'notes', 'created_at', 'updated_at'],
        'maintenance-records' => ['id', 'vehicle_id', 'provider_id', 'appointment_date', 'appointment_time', 'return_date', 'activity_type', 'mileage_at_service', 'cost', 'notes', 'created_at', 'updated_at'],
    ];

    public static function names(): array
    {
        return array_keys(self::MODELS);
    }

    public static function has(string $r): bool
    {
        return isset(self::MODELS[$r]);
    }

    public static function modelClass(string $r): string
    {
        return self::MODELS[$r];
    }

    public static function visible(string $r, int $groupId): Builder
    {
        $m = self::MODELS[$r];

        return $r === 'equipment' ? $m::visibleToGroup($groupId) : $m::forGroup($groupId);
    }

    public static function serialize(string $r, Model $m): array
    {
        $out = $m->only(self::FIELDS[$r]);

        if ($r === 'vehicles') {
            $out += ['brand' => $m->brand?->name, 'model' => $m->carModel?->name, 'vehicle_type' => $m->vehicleType?->name];
        }

        if ($r === 'issues') {
            $out['has_photo'] = (bool) $m->photo;
        }

        return $out;
    }

    public static function with(string $r): array
    {
        return $r === 'vehicles' ? ['brand', 'carModel', 'vehicleType'] : [];
    }
}
