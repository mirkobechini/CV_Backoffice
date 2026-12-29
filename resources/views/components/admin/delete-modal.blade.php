@props(['type', 'object'])

{{--
    Senza questo controllo il markup della modale (incluso il form che
    invia la DELETE) restava comunque nella pagina per chiunque, anche se
    il bottone che la apre è già nascosto altrove — innocuo lato server
    (la route resta comunque protetta da authorize('delete', ...)), ma
    un membro semplice vedeva comunque "Elimina definitivamente" nel
    sorgente della pagina (audit UX 2026-11-28).
--}}
@php
    if ($object && ! auth()->user()?->can('delete', $object)) {
        return;
    }
@endphp

@php
    $normalizedType = strtolower($type);
    $resourceConfig = [
        'vehicle' => ['label' => 'veicolo', 'route' => 'admin.vehicles.destroy', 'parameter' => 'vehicle'],
        'provider' => ['label' => 'officina', 'route' => 'admin.providers.destroy', 'parameter' => 'provider'],
        'issue' => ['label' => 'guasto', 'route' => 'admin.issues.destroy', 'parameter' => 'issue'],
        'equipmentissue' => [
            'label' => 'guasto attrezzatura',
            'route' => 'admin.equipment-issues.destroy',
            'parameter' => 'equipmentIssue',
        ],
        'maintenancerecord' => [
            'label' => 'manutenzione',
            'route' => 'admin.maintenance-records.destroy',
            'parameter' => 'maintenanceRecord',
        ],
        'equipmentmaintenancerecord' => [
            'label' => 'appuntamento attrezzatura',
            'route' => 'admin.equipment-maintenance-records.destroy',
            'parameter' => 'equipmentMaintenanceRecord',
        ],
        'appointmentpreset' => [
            'label' => 'preset appuntamento',
            'route' => 'admin.appointment-presets.destroy',
            'parameter' => 'appointmentPreset',
        ],
        'vehicletype' => [
            'label' => 'tipo veicolo',
            'route' => 'admin.vehicle-types.destroy',
            'parameter' => 'vehicleType',
        ],
        'equipmenttype' => [
            'label' => 'tipo di attrezzatura',
            'route' => 'admin.equipment-types.destroy',
            'parameter' => 'equipmentType',
        ],
        'equipment' => ['label' => 'attrezzatura', 'route' => 'admin.equipments.destroy', 'parameter' => 'equipment'],
        'deadline' => ['label' => 'scadenza', 'route' => 'admin.deadlines.destroy', 'parameter' => 'deadline'],
        'tire' => ['label' => 'set di gomme', 'route' => 'admin.tires.destroy', 'parameter' => 'tire'],
        'mileagelog' => [
            'label' => 'registro chilometrico',
            'route' => 'admin.mileage-logs.destroy',
            'parameter' => 'mileageLog',
        ],
        'fuellog' => [
            'label' => 'rifornimento',
            'route' => 'admin.fuel-logs.destroy',
            'parameter' => 'fuelLog',
        ],
        'fleetdevice' => [
            'label' => 'dispositivo',
            'route' => 'admin.fleet-devices.destroy',
            'parameter' => 'fleetDevice',
        ],
        'fuelcard' => [
            'label' => 'tessera',
            'route' => 'admin.fuel-cards.destroy',
            'parameter' => 'fuelCard',
        ],
    ];

    $config = $resourceConfig[$normalizedType] ?? [
        'label' => $type,
        'route' => 'admin.' . $normalizedType . 's.destroy',
        'parameter' => $type,
    ];

    $entityLabel = $config['label'];
    $destroyRouteName = $config['route'];
    $routeParameterName = $config['parameter'];
    $routeParameterValue = $object?->getRouteKey();
    $modalIdSuffix = $routeParameterValue ?? 'missing-' . $normalizedType;

    $displayValue = match ($normalizedType) {
        'vehicle' => $object->internal_code ?? ($object->license_plate ?? (string) $object->id),
        'issue', 'equipmentissue' => $object->description ?? (string) $object->id,
        'maintenancerecord', 'equipmentmaintenancerecord' => $object->activity_type ?? (string) $object->id,
        'tire' => trim(($object->season_label ?? '') . ' ' . ($object->brand ?? '')) ?: (string) $object->id,
        default => $object->name ?? ($object->title ?? (string) $object->id),
    };
@endphp

<div class="modal fade" id="confirmDeleteModal-{{ $modalIdSuffix }}" tabindex="-1"
    aria-labelledby="confirmDeleteModalLabel-{{ $modalIdSuffix }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="confirmDeleteModalLabel-{{ $modalIdSuffix }}">Confermare eliminazione
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <div class="modal-body">
                Sei sicuro di voler eliminare "{{ $displayValue }}"
                @if ($normalizedType === 'vehicle')
                    , tutti i guasti e le manutenzioni associate
                @endif
                ?
                <br>
                Questa azione non può essere annullata.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                    aria-label="Annulla eliminazione {{ $entityLabel }} {{ $displayValue }}">Annulla</button>
                @if ($routeParameterValue)
                    <form action="{{ route($destroyRouteName, [$routeParameterName => $routeParameterValue]) }}"
                        method="POST" data-single-submit="true">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="back" value="{{ url()->full() }}">
                        <input type="submit" class="btn btn-danger" value="Elimina definitivamente"
                            data-loading-text="Eliminazione..."
                            aria-label="Conferma eliminazione {{ $entityLabel }} {{ $displayValue }}">
                    </form>
                @else
                    <button type="button" class="btn btn-danger" disabled>Elimina non disponibile</button>
                @endif
            </div>
        </div>
    </div>
</div>
