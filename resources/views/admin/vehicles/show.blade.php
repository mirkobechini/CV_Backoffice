@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Flotta')],
        ['label' => __('Veicoli'), 'url' => route('admin.vehicles.index')],
        ['label' => $vehicle->internal_code],
    ]" />
@endsection

@section('detail-topbar-title', $vehicle->internal_code.' · '.($vehicle->carModel?->name ?? ''))
@section('detail-topbar-back-url', request('back', route('admin.vehicles.index')))
@section('detail-topbar-actions')
    @can('update', $vehicle)
        <a href="{{ route('admin.vehicles.edit', $vehicle->id) }}" title="{{ __('Modifica') }}"
            aria-label="{{ __('Modifica') }}">
            <i class="fa-solid fa-pen"></i>
        </a>
    @endcan
    <div class="dropdown topbar-detail-kebab">
        <button type="button" data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false"
            aria-label="{{ __('Altre azioni') }}">
            <i class="fa-solid fa-ellipsis-vertical"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('admin.vehicles.pdf', $vehicle->id) }}" target="_blank"><i
                        class="fa-solid fa-file-pdf" style="width:16px;"></i> PDF</a></li>
            <li><a class="dropdown-item" href="{{ route('admin.vehicles.qr-label', $vehicle->id) }}"
                    target="_blank"><i class="fa-solid fa-qrcode" style="width:16px;"></i> QR</a></li>
        </ul>
    </div>
@endsection

@section('content')

    <div class="page-actions page-actions-topbar-only">
        <a href="{{ request('back', route('admin.vehicles.index')) }}" class="btn page-actions-back">
            <i class="fa-solid fa-arrow-left"></i> {{ __('Torna') }}
        </a>
        <a href="{{ route('admin.vehicles.pdf', $vehicle->id) }}" class="btn outline-solid page-actions-extra"
            target="_blank">
            <i class="fa-solid fa-file-pdf"></i> PDF
        </a>
        <a href="{{ route('admin.vehicles.qr-label', $vehicle->id) }}" class="btn outline-solid page-actions-extra"
            target="_blank" title="{{ __('Etichetta QR da stampare e attaccare sul mezzo') }}">
            <i class="fa-solid fa-qrcode"></i> QR
        </a>
        @can('update', $vehicle)
            <a href="{{ route('admin.vehicles.edit', $vehicle->id) }}" class="btn primary page-actions-extra">
                <i class="fa-solid fa-pen"></i> {{ __('Modifica') }}
            </a>
        @endcan
    </div>

    <x-admin.vehicle-show.timing-belt-prompt :vehicle="$vehicle" />

    @php
        // Un membro semplice non vede scadenze/storico su questa pagina
        // (segnalato da Mirko 2026-11-28): sono gestione, non qualcosa
        // che gli serve per operare sul veicolo del giorno per giorno.
        $me = auth()->user();
        $seeDeadlines = $me->canView('deadlines');
        $revisione = $deadlines->get($deadlinesTypes['revisione']);
        $ossigeno = $deadlines->get($deadlinesTypes['ossigeno']);
        $tagliando = $deadlines->get($deadlinesTypes['tagliando']);
        $cinghia = $deadlines->get($deadlinesTypes['cinghia']);
        $assicurazione = $deadlines->get('Assicurazione');
        $activeDeadlines = collect([$revisione, $ossigeno, $tagliando, $cinghia, $assicurazione])
            ->filter()
            ->filter(fn($d) => in_array($d->automatic_status, ['pending', 'expired']));
        $missingEquipment = $vehicle->missingRequiredEquipment();
        // Colore del conteggio sui tab in base alla gravità, non un
        // arancione piatto: rosso se c'è almeno una scadenza scaduta/un
        // guasto aperto, giallo se solo "in scadenza"/"in lavorazione".
        $deadlinesCountColor = $activeDeadlines->contains(fn($d) => $d->automatic_status === 'expired') ? 'red' : 'amber';
        $issuesCountColor = $vehicle->open_issues->contains(fn($i) => $i->status === 'open') ? 'red' : 'amber';
    @endphp

    {{-- Header veicolo --}}
    <div class="veh-header">
        <div class="veh-avatar"><i class="fa-solid fa-truck"></i></div>
        <div class="veh-title">
            <h1>{{ $vehicle->internal_code }}</h1>
            <div class="sub">{{ $vehicle->license_plate ?? '—' }} · {{ $vehicle->vehicleType->name ?? 'N/A' }} ·
                {{ $vehicle->fuel_type_display_label ?? '—' }}</div>
        </div>
        <div class="veh-badges">
            @if ($inWorkshop)
                <span class="badge b-red">{{ __('In officina') }}</span>
            @else
                <span class="badge b-green">{{ __('Disponibile') }}</span>
            @endif
            @if (!$vehicle->vehicleType)
                <span class="badge b-gray">{{ __('Nessun tipo assegnato') }}</span>
            @elseif ($missingEquipment->isNotEmpty())
                <span class="badge b-gray" title="{{ __('Manca: ') }}{{ $missingEquipment->pluck('name')->join(', ') }}">
                    {{ __('Equip. da integrare') }}</span>
            @endif
        </div>
        <div class="veh-meta">
            <div class="meta-item">
                <div class="lbl">{{ __('Km attuali') }}</div>
                <div class="val">{{ number_format($vehicle->mileage ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="meta-item">
                <div class="lbl">{{ __('Immatricol.') }}</div>
                <div class="val">{{ $vehicle->immatricolation_date?->format('m/Y') ?? '—' }}</div>
            </div>
            <div class="meta-item">
                <div class="lbl">{{ __('Garanzia') }}</div>
                <div class="val" style="color:{{ $vehicle->is_warranty_expired ? 'var(--red)' : 'var(--green)' }}">
                    {{ $vehicle->is_warranty_expired ? '✕ '.__('Scaduta') : '✓ '.__('Attiva') }}
                </div>
            </div>
        </div>
    </div>

    {{--
        Scheda a tab invece di 11 card impilate in scroll continuo (restyle
        "Saru", ADR §19). Il contenuto di ogni tab resta renderizzato lato
        server come prima (nessuna rimozione dal DOM): solo mostrato/
        nascosto via Bootstrap Tab (data-bs-toggle="tab"), così i test
        Feature che leggono il contenuto della pagina restano validi senza
        modifiche.
    --}}
    <div class="veh-tabs">
        <ul class="nav veh-tab-nav" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="veh-tab-panoramica-btn" data-bs-toggle="tab"
                    data-bs-target="#veh-tab-panoramica" type="button" role="tab" aria-controls="veh-tab-panoramica"
                    aria-selected="true">{{ __('Panoramica') }}</button>
            </li>
            @if ($seeDeadlines)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="veh-tab-scadenze-btn" data-bs-toggle="tab"
                        data-bs-target="#veh-tab-scadenze" type="button" role="tab" aria-controls="veh-tab-scadenze"
                        aria-selected="false">{{ __('Scadenze') }}
                        @if ($activeDeadlines->isNotEmpty())
                            <span class="nav-link-count {{ $deadlinesCountColor }}">· {{ $activeDeadlines->count() }}</span>
                        @endif
                    </button>
                </li>
            @endif
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="veh-tab-manutenzioni-btn" data-bs-toggle="tab"
                    data-bs-target="#veh-tab-manutenzioni" type="button" role="tab" aria-controls="veh-tab-manutenzioni"
                    aria-selected="false">{{ __('Manutenzioni') }}
                    @if ($vehicle->open_issues->isNotEmpty())
                        <span class="nav-link-count {{ $issuesCountColor }}">· {{ $vehicle->open_issues->count() }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="veh-tab-pneumatici-btn" data-bs-toggle="tab"
                    data-bs-target="#veh-tab-pneumatici" type="button" role="tab" aria-controls="veh-tab-pneumatici"
                    aria-selected="false">{{ __('Pneumatici') }}</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="veh-tab-attrezzatura-btn" data-bs-toggle="tab"
                    data-bs-target="#veh-tab-attrezzatura" type="button" role="tab" aria-controls="veh-tab-attrezzatura"
                    aria-selected="false">{{ __('Attrezzatura') }}</button>
            </li>
            @if ($seeDeadlines)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="veh-tab-storico-btn" data-bs-toggle="tab"
                        data-bs-target="#veh-tab-storico" type="button" role="tab" aria-controls="veh-tab-storico"
                        aria-selected="false">{{ __('Storico') }}</button>
                </li>
            @endif
        </ul>

        <div class="tab-content veh-tab-content">
            <div class="tab-pane fade show active" id="veh-tab-panoramica" role="tabpanel"
                aria-labelledby="veh-tab-panoramica-btn">
                <div class="veh-grid veh-grid-2col">
                    <x-admin.vehicle-show.registry-card :vehicle="$vehicle" />
                    @if ($seeDeadlines)
                        <x-admin.vehicle-show.deadlines-active-card :vehicle="$vehicle" :active-deadlines="$activeDeadlines" />
                    @endif
                    <x-admin.vehicle-show.tech-specs-card :vehicle="$vehicle" />
                    @if ($me->canView('tires'))
                    <x-admin.vehicle-show.tires-summary-card :vehicle="$vehicle" />
                    @endif
                    @if ($seeDeadlines)
                    <x-admin.vehicle-show.documents-card :vehicle="$vehicle" />
                    @endif
                    @if ($me->canView('equipment'))
                    <x-admin.vehicle-show.equipment-summary-card :vehicle="$vehicle" :missing-equipment="$missingEquipment" />
                    @endif
                    <x-admin.vehicle-show.reliability-trend-card :reliability-trend="$reliabilityTrend" />
                </div>
            </div>

            @if ($seeDeadlines)
                <div class="tab-pane fade" id="veh-tab-scadenze" role="tabpanel" aria-labelledby="veh-tab-scadenze-btn">
                    <div class="veh-grid veh-grid-2col">
                        <x-admin.vehicle-show.deadlines-active-card :vehicle="$vehicle" :active-deadlines="$activeDeadlines" />
                        <x-admin.vehicle-show.deadlines-status-card :deadlines="$deadlines" />
                    </div>
                </div>
            @endif

            <div class="tab-pane fade" id="veh-tab-manutenzioni" role="tabpanel"
                aria-labelledby="veh-tab-manutenzioni-btn">
                @if ($me->level('issues') !== 'none')
                <x-admin.vehicle-show.issues-card :vehicle="$vehicle" :issue-providers="$issueProviders" />
                @endif
                @if ($me->canView('appointments'))
                <x-admin.vehicle-show.appointments-history-card :appointments="$vehicleAppointments" />
                @endif
            </div>

            <div class="tab-pane fade" id="veh-tab-pneumatici" role="tabpanel" aria-labelledby="veh-tab-pneumatici-btn">
                @if ($me->canView('tires'))
                <x-admin.vehicle-show.tires-card :vehicle="$vehicle" />
                @endif
            </div>

            <div class="tab-pane fade" id="veh-tab-attrezzatura" role="tabpanel"
                aria-labelledby="veh-tab-attrezzatura-btn">
                @if ($me->canView('equipment'))
                <x-admin.vehicle-show.equipment-card :vehicle="$vehicle" :assignable-equipment="$assignableEquipment"
                    :missing-equipment="$missingEquipment" />
                @endif
            </div>

            @if ($seeDeadlines)
                <div class="tab-pane fade" id="veh-tab-storico" role="tabpanel" aria-labelledby="veh-tab-storico-btn">
                    <x-admin.vehicle-show.deadlines-history-card :vehicle="$vehicle" />
                    <x-admin.vehicle-show.tire-changes-history-card :tire-changes="$vehicle->tireChanges" />
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ogni voce del menu "assegna attrezzatura" è un piccolo form a sé
            // (il pulsante invia direttamente): se l'attrezzatura scelta è già
            // assegnata a un altro veicolo, chiede conferma prima di spostarla.
            document.querySelectorAll('.eq-assign-form').forEach((form) => {
                form.addEventListener('submit', function(event) {
                    const button = form.querySelector('button[type="submit"]');
                    if (button.dataset.assigned === '1') {
                        const confirmed = confirm(
                            @json(__('Questa attrezzatura è già assegnata a')) + ' ' + button.dataset.assignedTo +
                            '. ' + @json(__('Spostarla su questo veicolo?'))
                        );
                        if (!confirmed) {
                            event.preventDefault();
                        }
                    }
                });
            });
        });
    </script>
@endsection
