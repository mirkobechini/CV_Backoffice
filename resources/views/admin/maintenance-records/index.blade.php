@extends('layouts.app')

@section('breadcrumb')
    @if ($activityTypeFilter === \App\Models\MaintenanceRecord::ACTIVITY_WASH)
        <x-admin.breadcrumb :items="[
            ['label' => __('Flotta')],
            ['label' => __('Lavaggi')],
        ]" />
    @else
        <x-admin.breadcrumb :items="[
            ['label' => __('Manutenzione')],
            ['label' => __('Appuntamenti')],
        ]" />
    @endif
@endsection

@section('content')
    @php
        $activityBadge = fn($type) => match ($type) {
            \App\Models\MaintenanceRecord::ACTIVITY_TAGLIANDO => 'b-blue',
            'Riparazione' => 'b-red',
            \App\Models\MaintenanceRecord::ACTIVITY_REVISION_MINISTERIAL => 'b-blue',
            \App\Models\MaintenanceRecord::ACTIVITY_REVISION_OXYGEN => 'b-green',
            \App\Models\MaintenanceRecord::ACTIVITY_TIMING_BELT => 'b-purple',
            default => 'b-gray',
        };
        $statusFilterUrl = fn($status) => route('admin.maintenance-records.index', array_merge(request()->except(['status_filter', 'page']), $status === 'all' ? [] : ['status_filter' => $status]));
        $relativeDate = function ($date) {
            if (! $date) {
                return null;
            }
            $days = (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false);
            if ($days === 0) {
                return __('oggi');
            }
            return $days > 0 ? __('tra :n giorni', ['n' => $days]) : __(':n giorni fa', ['n' => abs($days)]);
        };
    @endphp

    <div class="table-card">
        <div class="toolbar">
            <div class="toolbar-left">
                <h2>{{ $activityTypeFilter === \App\Models\MaintenanceRecord::ACTIVITY_WASH ? __('Elenco lavaggi') : __('Elenco appuntamenti') }}</h2>
                <div class="filters">
                    <a href="{{ $statusFilterUrl('all') }}"
                        class="chip {{ $statusFilter === 'all' ? 'on' : '' }}">{{ __('Tutti') }}</a>
                    <a href="{{ $statusFilterUrl('scheduled') }}"
                        class="chip {{ $statusFilter === 'scheduled' ? 'on' : '' }}">{{ __('In programma') }}</a>
                    <a href="{{ $statusFilterUrl('completed') }}"
                        class="chip {{ $statusFilter === 'completed' ? 'on' : '' }}">{{ __('Completati') }}</a>
                    <a href="{{ $statusFilterUrl('with_issues') }}"
                        class="chip {{ $statusFilter === 'with_issues' ? 'on' : '' }}">{{ __('Con guasti') }}</a>
                </div>
            </div>
            <div class="filters">
                <form action="{{ route('admin.maintenance-records.index') }}" method="GET" class="filters"
                    style="align-items:center;">
                    @foreach (request()->except('q', 'page', 'vehicle_id') as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <select name="vehicle_id" class="select" style="width:auto;" onchange="this.form.submit()">
                        <option value="">{{ __('Tutti i veicoli') }}</option>
                        @foreach ($vehicles as $vehicleOption)
                            <option value="{{ $vehicleOption->id }}"
                                {{ (string) $vehicleFilter === (string) $vehicleOption->id ? 'selected' : '' }}>
                                {{ $vehicleOption->internal_code }}
                            </option>
                        @endforeach
                    </select>
                    <div class="search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="q" placeholder="{{ __('cerca veicolo o descrizione') }}"
                            value="{{ request('q') }}">
                        @if (request('q'))
                            <a href="{{ route('admin.maintenance-records.index') }}" class="clear-search"><i
                                    class="fa-solid fa-xmark"></i></a>
                        @endif
                    </div>
                </form>
                <a href="{{ route('admin.maintenance-records.calendar') }}" class="btn">
                    <i class="fa-solid fa-calendar"></i> {{ __('Calendario') }}
                </a>
                <a href="{{ route('admin.csv.export', 'maintenance-records') }}" class="btn"
                    title="{{ __('Scarica CSV') }}">
                    <i class="fa-solid fa-download"></i> CSV
                </a>
                {{-- Nascosto <768px: duplica il FAB "+" già nella bottom nav
                (restyle "Saru", ADR §19). --}}
                @php
                    $isCarWashView = $activityTypeFilter === \App\Models\MaintenanceRecord::ACTIVITY_WASH;
                    $createUrl = $isCarWashView
                        ? route('admin.maintenance-records.create', ['activity_type' => \App\Models\MaintenanceRecord::ACTIVITY_WASH, 'back' => url()->full()])
                        : route('admin.maintenance-records.create');
                @endphp
                @can('create', \App\Models\MaintenanceRecord::class)
                    @php $presets = $isCarWashView ? collect() : \App\Models\AppointmentPreset::ordered()->get(); @endphp
                    @if ($presets->isEmpty())
                        <a href="{{ $createUrl }}" class="btn primary page-header-quick-add">
                            <i class="fa-solid fa-plus"></i> {{ $isCarWashView ? __('Nuovo lavaggio') : __('Nuovo appuntamento') }}
                        </a>
                    @else
                        <div class="dropdown page-header-quick-add">
                            <button type="button" class="btn primary" data-bs-toggle="dropdown" data-bs-auto-close="true"
                                aria-expanded="false">
                                <i class="fa-solid fa-plus"></i> {{ __('Nuovo appuntamento') }}
                                <i class="fa-solid fa-chevron-down" style="font-size:10px;"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ $createUrl }}">{{ __('Appuntamento vuoto') }}</a></li>
                                @foreach ($presets as $preset)
                                    <li><a class="dropdown-item"
                                            href="{{ route('admin.maintenance-records.create', ['preset' => $preset->id, 'back' => url()->full()]) }}"><i
                                                class="fa-solid fa-bolt"></i> {{ $preset->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endcan
            </div>
        </div>

        <div class="table-responsive table-desktop-only">
            <table>
                <thead>
                    <tr>
                        <th>
                            <div class="th-wrap"><span>{{ __('Veicolo') }}</span>
                                <a href="{{ $groupToggleUrl('vehicle') }}"
                                    class="mini {{ $groupBy === 'vehicle' ? 'on' : '' }}"
                                    title="{{ __('Raggruppa per veicolo') }}">Grp</a>
                                <a href="{{ $sortToggleUrl('vehicle') }}"
                                    class="mini {{ $sortBy === 'vehicle' ? 'on' : '' }}"
                                    title="{{ __('Ordina per veicolo') }}">{{ $sortIcon('vehicle') }}</a>
                            </div>
                        </th>
                        <th>
                            <div class="th-wrap"><span>{{ __('Descrizione') }}</span>
                                <a href="{{ $groupToggleUrl('description') }}"
                                    class="mini {{ $groupBy === 'description' ? 'on' : '' }}"
                                    title="{{ __('Raggruppa per descrizione') }}">Grp</a>
                                <a href="{{ $sortToggleUrl('description') }}"
                                    class="mini {{ $sortBy === 'description' ? 'on' : '' }}"
                                    title="{{ __('Ordina per descrizione') }}">{{ $sortIcon('description') }}</a>
                            </div>
                        </th>
                        <th>
                            <div class="th-wrap"><span>{{ __('Data') }}</span>
                                <a href="{{ $groupToggleUrl('date') }}"
                                    class="mini {{ $groupBy === 'date' ? 'on' : '' }}"
                                    title="{{ __('Raggruppa per data') }}">Grp</a>
                                <a href="{{ $sortToggleUrl('date') }}"
                                    class="mini {{ $sortBy === 'date' ? 'on' : '' }}"
                                    title="{{ __('Ordina per data') }}">{{ $sortIcon('date') }}</a>
                            </div>
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $groups =
                            $groupBy !== null
                                ? $groupedMaintenanceRecords
                                : collect([__('Tutti gli appuntamenti') => $maintenanceRecords]);
                    @endphp

                    @forelse ($groups as $groupLabel => $groupRecords)
                        @if ($groupBy !== null)
                            <tr class="group-row" data-group-row="g{{ $loop->index }}" tabindex="0" role="button" aria-expanded="true">
                                <td colspan="4"><i class="fa-solid fa-chevron-down group-chevron"></i>{{ $groupLabel }} ({{ $groupRecords->count() }})</td>
                            </tr>
                        @endif

                        @foreach ($groupRecords as $record)
                            @php
                                $linkedIssues = $record->items
                                    ->where('itemable_type', \App\Models\Issue::class)
                                    ->map(fn($item) => $item->itemable)
                                    ->filter();
                                $linkedDeadlines = $record->items
                                    ->where('itemable_type', \App\Models\Deadline::class)
                                    ->map(fn($item) => $item->itemable)
                                    ->filter();
                                $description = $record->item_descriptions !== '' ? $record->item_descriptions : $record->activity_type ?? __('N/D');
                            @endphp
                            <tr @if ($groupBy !== null) data-groups="g{{ $loop->parent->index }}" @endif>
                                <td>
                                    <div class="vin">
                                        <span class="thumb t{{ ($record->vehicle_id % 5) + 1 }}"><i
                                                class="fa-solid fa-truck"></i></span>
                                        <div>
                                            <div class="vin-name">{{ $record->vehicle->brand->name ?? '' }}
                                                {{ $record->vehicle->carModel->name ?? 'N/A' }}</div>
                                            <div class="vin-sub">{{ $record->vehicle->internal_code ?? 'N/A' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="desc-cell">
                                        {{ $description }}
                                        @if ($record->activity_type)
                                            <span
                                                class="badge {{ $activityBadge($record->activity_type) }}">{{ $record->activity_type }}</span>
                                        @endif
                                        @if ($linkedIssues->isNotEmpty())
                                            <span class="badge b-red">{{ __('Guasto') }}</span>
                                        @endif
                                        @if ($linkedDeadlines->isNotEmpty())
                                            <span class="badge b-blue">{{ __('Scadenza') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="date-cell">
                                        <span class="date-main">{{ $record->appointment_date_time_formatted ?? 'N/A' }}</span>
                                        @if ($record->appointment_date)
                                            <span
                                                class="date-sub">{{ $relativeDate($record->appointment_date) }}</span>
                                        @endif
                                        @if ($record->cost !== null)
                                            <span class="date-sub">€ {{ number_format((float) $record->cost, 2, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <x-admin.row-actions
                                        :show-url="route('admin.maintenance-records.show', $record->id)"
                                        :edit-url="route('admin.maintenance-records.edit', $record->id)"
                                        :delete-target="'#confirmDeleteModal-' . $record->id" />
                                </td>
                            </tr>
                            <x-admin.delete-modal type="maintenanceRecord" :object="$record" />
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="4" class="empty">{{ $isCarWashView ? __('Nessun lavaggio trovato.') : __('Nessun appuntamento trovato.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lista a card <768px al posto della tabella con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati di
        `$maintenanceRecords` (non raggruppati — il raggruppamento resta
        una funzione desktop). --}}
        <div class="card-list-mobile">
            @forelse ($maintenanceRecords as $record)
                @php
                    $description = $record->item_descriptions !== '' ? $record->item_descriptions : $record->activity_type ?? __('N/D');
                @endphp
                <a href="{{ route('admin.maintenance-records.show', $record->id) }}" class="card-list-item">
                    <span class="thumb t{{ ($record->vehicle_id % 5) + 1 }}"><i class="fa-solid fa-truck"></i></span>
                    <div class="card-list-item-body">
                        <div class="card-list-item-title">{{ $description }}</div>
                        <div class="card-list-item-sub">{{ $record->vehicle->internal_code ?? 'N/A' }}</div>
                        @if ($record->activity_type)
                            <div class="card-list-item-tag">
                                <span
                                    class="badge {{ $activityBadge($record->activity_type) }}">{{ $record->activity_type }}</span>
                            </div>
                        @endif
                    </div>
                    @if ($record->appointment_date)
                        <div class="appt-card-side">
                            <div class="appt-card-datetime">
                                <div class="dash-date-box">
                                    <div class="month">{{ $record->appointment_date->translatedFormat('M') }}</div>
                                    <div class="day">{{ $record->appointment_date->format('d') }}</div>
                                </div>
                                @if ($record->appointment_time)
                                    <span class="appt-card-time">{{ substr($record->appointment_time, 0, 5) }}</span>
                                @endif
                            </div>
                            @if ($record->provider)
                                <div class="appt-card-location">{{ $record->provider->name }}</div>
                            @endif
                        </div>
                    @endif
                </a>
            @empty
                <p class="empty">{{ $isCarWashView ? __('Nessun lavaggio trovato.') : __('Nessun appuntamento trovato.') }}</p>
            @endforelse
        </div>
    </div>
@endsection
