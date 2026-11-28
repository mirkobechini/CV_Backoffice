@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Flotta')],
        ['label' => __('Veicoli')],
    ]" />
@endsection

@section('content')

    @php
        // Nessun risultato per questi filtri è una buona notizia (nessun
        // veicolo da integrare/con guasti/con scadenze), non un errore —
        // "Nessun veicolo trovato" generico suonava come un problema.
        $emptyMessage = match ($filter) {
            'incomplete' => __('Tutti i veicoli hanno l\'equipaggiamento completo.'),
            'issues' => __('Nessun veicolo con guasti aperti.'),
            'deadline' => __('Nessun veicolo con scadenze imminenti.'),
            default => __('Nessun veicolo trovato.'),
        };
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

    {{-- Header: titolo + conteggio flotta + esportazioni/nuovo (restyle "Saru", ADR §19) --}}
    <div class="page-header">
        <div>
            <h1 class="toolbar-title-redundant">{{ __('Veicoli') }}</h1>
            <div class="date">{{ trans_choice(':count veicolo nella flotta|:count veicoli nella flotta', $totalVehicles, ['count' => $totalVehicles]) }}
            </div>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('admin.csv.export', 'vehicles') }}" class="btn page-header-actions-extra"
                title="{{ __('Scarica CSV') }}">
                <i class="fa-solid fa-download"></i> CSV
            </a>
            <a href="{{ route('admin.vehicles.pdf.fleet-overview') }}" class="btn page-header-actions-extra"
                title="{{ __('Scarica PDF riepilogo flotta') }}">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
            {{-- Sotto i 768px, CSV/PDF si spostano in un kebab per lasciare
            spazio a ricerca e card (restyle "Saru", ADR §19). --}}
            <div class="dropdown page-header-kebab">
                <button type="button" class="btn" data-bs-toggle="dropdown" data-bs-auto-close="true"
                    aria-expanded="false" aria-label="{{ __('Altre azioni') }}">
                    <i class="fa-solid fa-ellipsis-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('admin.csv.export', 'vehicles') }}"><i
                                class="fa-solid fa-download" style="width:16px;"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.vehicles.pdf.fleet-overview') }}"><i
                                class="fa-solid fa-file-pdf" style="width:16px;"></i> PDF</a></li>
                </ul>
            </div>
            {{-- Nascosto <768px: duplica il FAB "+" già nella bottom nav (restyle
            "Saru", ADR §19). --}}
            @can('create', \App\Models\Vehicle::class)
                <a href="{{ route('admin.vehicles.create') }}" class="btn primary page-header-quick-add">
                    <i class="fa-solid fa-plus"></i> {{ __('Nuovo veicolo') }}
                </a>
            @endcan
        </div>
    </div>

    {{-- Ricerca + filtri, affiancati e prominenti (mockup validato con Mirko) --}}
    <div style="display:flex; gap:10px; align-items:center; margin-bottom:16px; flex-wrap:wrap;">
        <form action="{{ route('admin.vehicles.index') }}" method="GET" class="search" style="flex:1; min-width:240px;">
            @foreach (request()->except('q', 'page') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" placeholder="{{ __('Cerca per sigla, targa, modello…') }}"
                value="{{ request('q') }}" style="width:100%;">
            @if (request('q'))
                <a href="{{ route('admin.vehicles.index') }}" class="clear-search"><i
                        class="fa-solid fa-xmark"></i></a>
            @endif
        </form>
        <div class="filters">
            @php($chipBase = request()->except(['filter', 'page']))
            <a href="{{ route('admin.vehicles.index', $chipBase) }}"
                class="chip {{ $filter === 'all' ? 'on' : '' }}">{{ __('Tutti') }}</a>
            <a href="{{ route('admin.vehicles.index', array_merge($chipBase, ['filter' => 'available'])) }}"
                class="chip {{ $filter === 'available' ? 'on' : '' }}">{{ __('Disponibili') }}</a>
            <a href="{{ route('admin.vehicles.index', array_merge($chipBase, ['filter' => 'in_workshop'])) }}"
                class="chip {{ $filter === 'in_workshop' ? 'on' : '' }}">{{ __('In officina') }}</a>
            <a href="{{ route('admin.vehicles.index', array_merge($chipBase, ['filter' => 'deadline'])) }}"
                class="chip {{ $filter === 'deadline' ? 'on' : '' }}">{{ __('Con scadenze') }}</a>
            <a href="{{ route('admin.vehicles.index', array_merge($chipBase, ['filter' => 'issues'])) }}"
                class="chip {{ $filter === 'issues' ? 'on' : '' }}">{{ __('Guasti') }}</a>
            <a href="{{ route('admin.vehicles.index', array_merge($chipBase, ['filter' => 'incomplete'])) }}"
                class="chip {{ $filter === 'incomplete' ? 'on' : '' }}">{{ __('Da integrare') }}</a>
        </div>
    </div>

    <div class="table-card">
        <div class="legend">
            <span class="legend-item"><span class="dot-type leg-tagliando"></span>{{ __('Tagliando') }}</span>
            <span class="legend-item"><span class="dot-type leg-cinghia"></span>{{ __('Cinghia') }}</span>
            <span class="legend-item"><span class="dot-type leg-revisione"></span>{{ __('Revisione') }}</span>
            <span class="legend-item"><span class="dot-type leg-ossigeno"></span>{{ __('Ossigeno') }}</span>
        </div>

        <div class="table-responsive veh-table-desktop">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Veicolo') }}</th>
                        <th>{{ __('Codice') }}</th>
                        <th>{{ __('Km attuali') }}</th>
                        <th>{{ __('Ultimo lavaggio') }}</th>
                        <th>{{ __('Prossima scadenza') }}</th>
                        <th>{{ __('Stato') }}</th>
                        <th>{{ __('Guasti') }}</th>
                        <th>{{ __('Equip.') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehicles as $vehicle)
                        <tr>
                            <td>
                                <div class="vin">
                                    <span class="thumb t{{ ($vehicle->id % 5) + 1 }}"><i
                                            class="fa-solid fa-truck"></i></span>
                                    <div>
                                        <div class="vin-name">{{ $vehicle->brand->name ?? '' }}
                                            {{ $vehicle->carModel->name ?? 'N/A' }}</div>
                                        <div class="vin-sub">{{ $vehicle->license_plate ?? '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="code">{{ $vehicle->internal_code }}</td>
                            <td>
                                <div class="km-cell">{{ number_format($vehicle->mileage ?? 0, 0, ',', '.') }} km</div>
                                @if ($vehicle->previousMileageLog)
                                    <div class="km-sub">
                                        {{ number_format($vehicle->previousMileageLog->mileage, 0, ',', '.') }} ·
                                        {{ $vehicle->previousMileageLog->log_date?->translatedFormat('d M') }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($vehicle->lastCarWash)
                                    <div class="km-cell">{{ $vehicle->lastCarWash->return_date->translatedFormat('d M') }}</div>
                                    <div class="km-sub">{{ $relativeDate($vehicle->lastCarWash->return_date) }}</div>
                                @else
                                    <span class="badge b-gray">{{ __('Mai') }}</span>
                                @endif
                            </td>
                            <td>
                                @php($activeDeadlines = $vehicle->deadlines->filter(fn($d) => in_array($d->automatic_status, ['pending', 'expired']))->take(2))
                                @if ($activeDeadlines->isEmpty())
                                    <span class="badge b-green">{{ __('Nessuna') }}</span>
                                @else
                                    <div class="deadline">
                                        @foreach ($activeDeadlines as $deadline)
                                            <div class="dl-row">
                                                <span class="dot-type leg-{{ $deadline->type_slug }}"></span>
                                                <span class="dl-type">{{ $deadline->type }}</span>
                                                <span
                                                    class="count c-{{ match ($deadline->status_color) {
                                                        'red' => 'red',
                                                        'yellow' => 'amber',
                                                        'green' => 'green',
                                                        default => 'gray',
                                                    } }}">{{ $deadline->days_label }}</span>
                                            </div>
                                            <div class="dl-row">
                                                <span class="dl-date">scad.
                                                    {{ $deadline->due_date?->translatedFormat('d M') ?? '—' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($inWorkshopVehicleIds->contains($vehicle->id))
                                    <span class="badge b-red">{{ __('In officina') }}</span>
                                @else
                                    <span class="badge b-green">{{ __('Disponibile') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($vehicle->open_issues_count > 0 && $vehicle->in_progress_issues_count > 0)
                                    <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-start;">
                                        <span class="badge b-red">⚠ {{ __('Aperti') }}
                                            {{ $vehicle->open_issues_count }}</span>
                                        <span class="badge b-amber">◐ {{ __('Lavoraz.') }}
                                            {{ $vehicle->in_progress_issues_count }}</span>
                                    </div>
                                @elseif($vehicle->open_issues_count > 0)
                                    <span class="badge b-red">⚠ {{ __('Aperti') }}
                                        {{ $vehicle->open_issues_count }}</span>
                                @elseif($vehicle->in_progress_issues_count > 0)
                                    <span class="badge b-amber">◐ {{ __('Lavoraz.') }}
                                        {{ $vehicle->in_progress_issues_count }}</span>
                                @else
                                    <span class="badge b-green">{{ __('OK') }}</span>
                                @endif
                            </td>
                            <td>
                                @php($missingEquipment = $vehicle->missingRequiredEquipment())
                                @if (!$vehicle->vehicleType)
                                    <span class="badge b-gray">{{ __('No tipo') }}</span>
                                @elseif ($missingEquipment->isEmpty())
                                    <span class="badge b-green">{{ __('OK') }}</span>
                                @else
                                    <span class="badge b-red"
                                        title="{{ __('Manca: ') }}{{ $missingEquipment->pluck('name')->join(', ') }}">{{ __('Da integrare') }}</span>
                                @endif
                            </td>
                            <td>
                                <x-admin.row-actions
                                    :show-url="route('admin.vehicles.show', $vehicle->id)"
                                    :edit-url="route('admin.vehicles.edit', $vehicle->id)"
                                    :delete-target="'#confirmDeleteModal-' . $vehicle->id" />
                            </td>
                        </tr>
                        <x-admin.delete-modal type="vehicle" :object="$vehicle" />
                    @empty
                        <tr>
                            <td colspan="9" class="empty">{{ $emptyMessage }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lista a card <768px al posto della tabella desktop con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati, stesso
        `$vehicles`, solo layout diverso. --}}
        <div class="veh-list-mobile">
            @forelse ($vehicles as $vehicle)
                @php($activeDeadlines = $vehicle->deadlines->filter(fn($d) => in_array($d->automatic_status, ['pending', 'expired']))->sortBy('due_date')->take(1))
                <a href="{{ route('admin.vehicles.show', $vehicle->id) }}" class="veh-card-mobile">
                    <span class="thumb t{{ ($vehicle->id % 5) + 1 }}"><i class="fa-solid fa-truck"></i></span>
                    <div class="veh-card-mobile-body">
                        <div class="veh-card-mobile-name">{{ $vehicle->internal_code }} ·
                            {{ $vehicle->brand->name ?? '' }} {{ $vehicle->carModel->name ?? 'N/A' }}</div>
                        <div class="veh-card-mobile-km">{{ number_format($vehicle->mileage ?? 0, 0, ',', '.') }} km
                            @if ($vehicle->lastCarWash)
                                · {{ __('lavaggio') }} {{ $relativeDate($vehicle->lastCarWash->return_date) }}
                            @endif
                        </div>
                        @if ($activeDeadlines->isNotEmpty())
                            @php($deadline = $activeDeadlines->first())
                            <span
                                class="badge {{ match ($deadline->status_color) {
                                    'red' => 'b-red',
                                    'yellow' => 'b-amber',
                                    default => 'b-green',
                                } }} veh-card-mobile-deadline">{{ $deadline->type }}
                                {{ $deadline->days_label }}</span>
                        @elseif($vehicle->open_issues_count > 0)
                            <span class="badge b-red veh-card-mobile-deadline">⚠ {{ __('Guasti aperti') }}
                                {{ $vehicle->open_issues_count }}</span>
                        @else
                            <span class="badge b-green veh-card-mobile-deadline">{{ __('Nessuna scadenza vicina') }}</span>
                        @endif
                    </div>
                    @if ($inWorkshopVehicleIds->contains($vehicle->id))
                        <span class="badge b-red">{{ __('Officina') }}</span>
                    @else
                        <span class="badge b-green">{{ __('Disp.') }}</span>
                    @endif
                </a>
            @empty
                <p class="empty">{{ $emptyMessage }}</p>
            @endforelse
        </div>

        @if ($vehicles->hasPages())
            <div class="pagination">
                <span>{{ __('Pagina') }} {{ $vehicles->currentPage() }} / {{ $vehicles->lastPage() }} ·
                    {{ $vehicles->total() }}</span>
                <nav>
                    {{ $vehicles->links() }}
                </nav>
            </div>
        @endif
    </div>
@endsection
