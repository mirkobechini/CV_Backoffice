<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Aree e livelli dei permessi per ruolo. Il capo ha sempre "edit"; per
 * sottocapo e membro valgono le righe di role_permissions, altrimenti i default.
 * "limited" = vista ridotta, solo per veicoli, guasti e attrezzature.
 */
class Permissions
{
    public const NONE = 'none';

    public const LIMITED = 'limited';

    public const VIEW = 'view';

    public const EDIT = 'edit';

    private const LIMITED_ROUTES = [
        'admin.vehicles.index', 'admin.vehicles.show',
        'admin.issues.index', 'admin.issues.show',
        'admin.equipments.index', 'admin.equipments.show',
    ];

    private const RESOURCE_AREAS = [
        'vehicles' => 'vehicles', 'vehicles-pdf' => 'vehicles', 'vehicle-types' => 'vehicles',
        'issues' => 'issues',
        'deadlines' => 'deadlines', 'documents' => 'deadlines',
        'maintenance-records' => 'appointments', 'appointment-presets' => 'appointments', 'providers' => 'appointments',
        'mileage-logs' => 'fleet', 'fuel-logs' => 'fleet', 'fleet-devices' => 'fleet', 'fuel-cards' => 'fleet',
        'equipments' => 'equipment', 'equipment-types' => 'equipment', 'equipment-issues' => 'equipment',
        'equipment-maintenance-records' => 'equipment',
        'tires' => 'tires',
        'statistics' => 'statistics',
        'recurring-tasks' => 'tasks',
    ];

    private const POLICY_AREAS = [
        'Vehicle' => 'vehicles', 'VehicleType' => 'vehicles',
        'Issue' => 'issues',
        'Deadline' => 'deadlines',
        'MaintenanceRecord' => 'appointments', 'Provider' => 'appointments', 'AppointmentPreset' => 'appointments',
        'MileageLog' => 'fleet', 'FuelLog' => 'fleet', 'FleetDevice' => 'fleet', 'FuelCard' => 'fleet',
        'Equipment' => 'equipment', 'EquipmentType' => 'equipment', 'EquipmentIssue' => 'equipment',
        'EquipmentMaintenanceRecord' => 'equipment',
        'Tire' => 'tires',
    ];

    /** @return array<string, string> */
    public static function areas(): array
    {
        return [
            'vehicles' => __('Veicoli'),
            'issues' => __('Guasti'),
            'deadlines' => __('Scadenze e documenti'),
            'appointments' => __('Appuntamenti e officine'),
            'fleet' => __('Rifornimenti, km, tessere, pedaggi'),
            'equipment' => __('Attrezzature'),
            'tires' => __('Pneumatici'),
            'statistics' => __('Statistiche'),
            'tasks' => __('Attività periodiche'),
        ];
    }

    /** @return array<string, string> livelli selezionabili per l'area */
    public static function levels(string $area): array
    {
        $levels = [
            self::NONE => __('Nessuno'),
            self::LIMITED => __('Solo dati base'),
            self::VIEW => __('Vede'),
            self::EDIT => __('Modifica'),
        ];

        if (! in_array($area, ['vehicles', 'issues', 'equipment'], true)) {
            unset($levels[self::LIMITED]);
        }
        if ($area === 'statistics') {
            unset($levels[self::EDIT]);
        }

        return $levels;
    }

    public static function default(string $role, string $area): string
    {
        if ($role === Group::ROLE_SOTTOCAPO) {
            return $area === 'statistics' ? self::VIEW : self::EDIT;
        }

        return in_array($area, ['vehicles', 'issues', 'equipment'], true) ? self::LIMITED : self::NONE;
    }

    public static function forPolicy(string $policy): string
    {
        return self::POLICY_AREAS[Str::beforeLast(class_basename($policy), 'Policy')];
    }

    /** Area della rotta corrente, null se la rotta non è soggetta ai permessi. */
    public static function routeArea(Request $request): ?string
    {
        $name = (string) $request->route()?->getName();
        if (! str_starts_with($name, 'admin.')) {
            return null;
        }
        if ($name === 'admin.csv.export') {
            $entity = (string) $request->route('entity');

            return self::RESOURCE_AREAS[$entity] ?? null;
        }
        if (str_starts_with($name, 'admin.vehicles.equipment.')) {
            return 'equipment';
        }
        if ($name === 'admin.vehicles.timing-belt-deadline') {
            return 'deadlines';
        }

        return self::RESOURCE_AREAS[explode('.', $name)[1]] ?? null;
    }

    public static function needsEdit(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        return ! $request->isMethodSafe()
            || Str::endsWith($name, ['.create', '.edit', '.bulk'])
            || str_starts_with($name, 'admin.issues.backfill-parts.');
    }

    public static function allowsLimited(Request $request): bool
    {
        return in_array($request->route()?->getName(), self::LIMITED_ROUTES, true);
    }
}
