@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Manutenzione')],
        ['label' => __('Guasti')],
    ]" />
@endsection

@section('content')
    @php
        $statusFilterUrl = fn($status) => route('admin.issues.index', array_merge(request()->except(['status_filter', 'page']), $status === 'all' ? [] : ['status_filter' => $status]));
        $viewToggleUrl = fn($v) => route('admin.issues.index', array_merge(request()->except(['view', 'status_filter', 'group_by', 'page']), ['view' => $v]));
    @endphp

    <div class="table-card">
        <div class="toolbar toolbar-reorder-mobile">
            <div class="toolbar-left">
                <h2 class="toolbar-title-redundant">{{ __('Elenco guasti') }}</h2>
                <div class="filters">
                    <a href="{{ $statusFilterUrl('all') }}"
                        class="chip {{ $statusFilter === 'all' ? 'on' : '' }}">{{ __('Tutti') }}</a>
                    <a href="{{ $statusFilterUrl('open') }}"
                        class="chip {{ $statusFilter === 'open' ? 'on' : '' }}">{{ __('Aperti') }}</a>
                    <a href="{{ $statusFilterUrl('in_progress') }}"
                        class="chip {{ $statusFilter === 'in_progress' ? 'on' : '' }}">{{ __('In lavorazione') }}</a>
                    <a href="{{ $statusFilterUrl('closed') }}"
                        class="chip {{ $statusFilter === 'closed' ? 'on' : '' }}">{{ __('Risolti') }}</a>
                </div>
                <div class="filters" role="group" aria-label="{{ __('Vista') }}">
                    <a href="{{ $viewToggleUrl('table') }}" class="chip {{ $view === 'table' ? 'on' : '' }}"
                        title="{{ __('Vista tabella') }}">
                        <i class="fa-solid fa-table-list"></i> {{ __('Tabella') }}
                    </a>
                    <a href="{{ $viewToggleUrl('card') }}" class="chip {{ $view === 'card' ? 'on' : '' }}"
                        title="{{ __('Vista card, raggruppata per veicolo, solo guasti non chiusi di default') }}">
                        <i class="fa-solid fa-grip"></i> {{ __('Card') }}
                    </a>
                </div>
            </div>
            <div class="filters">
                <form action="{{ route('admin.issues.index') }}" method="GET" class="search">
                    @foreach (request()->except('q', 'page') as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" placeholder="{{ __('cerca veicolo o descrizione') }}"
                        value="{{ request('q') }}">
                    @if (request('q'))
                        <a href="{{ route('admin.issues.index') }}" class="clear-search"><i
                                class="fa-solid fa-xmark"></i></a>
                    @endif
                </form>
                {{-- Scroll orizzontale invece di a capo sotto i 768px: tre
                pulsanti con etichetta lunga impilati verticalmente
                prendevano troppo spazio sopra la lista (restyle "Saru",
                issue-563). --}}
                <div class="toolbar-icon-actions">
                    @if ($issuesWithoutPartCount > 0 && auth()->user()->canUseLicenseFeature(\App\Models\License::FEATURE_AI_BACKFILL))
                        <a href="{{ route('admin.issues.backfill-parts.index') }}" class="btn" title="{{ __('Assegna la parte del veicolo ai guasti che ne sono ancora privi') }}">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> {{ __('Allinea parti') }} ({{ $issuesWithoutPartCount }})
                        </a>
                    @endif
                    <a href="{{ route('admin.csv.export', 'issues') }}" class="btn" title="{{ __('Scarica CSV') }}">
                        <i class="fa-solid fa-download"></i> CSV
                    </a>
                    <a href="{{ route('admin.csv-import.index') }}" class="btn">
                        <i class="fa-solid fa-file-import"></i> {{ __('Importa CSV') }}
                    </a>
                </div>
                {{-- Nascosto <768px: duplica il FAB "+" già nella bottom nav
                (restyle "Saru", ADR §19). --}}
                @can('create', \App\Models\Issue::class)
                    <a href="{{ route('admin.issues.create') }}" class="btn primary page-header-quick-add">
                        <i class="fa-solid fa-plus"></i> {{ __('Nuovo guasto') }}
                    </a>
                @endcan
            </div>
        </div>

        @if ($view === 'table')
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
                        <th>{{ __('Descrizione') }}</th>
                        <th>
                            <div class="th-wrap"><span>{{ __('Parte') }}</span>
                                <a href="{{ $groupToggleUrl('part') }}"
                                    class="mini {{ $groupBy === 'part' ? 'on' : '' }}"
                                    title="{{ __('Raggruppa per parte') }}">Grp</a>
                                <a href="{{ $sortToggleUrl('part') }}"
                                    class="mini {{ $sortBy === 'part' ? 'on' : '' }}"
                                    title="{{ __('Ordina per parte') }}">{{ $sortIcon('part') }}</a>
                            </div>
                        </th>
                        <th>
                            <div class="th-wrap"><span>{{ __('Stato') }}</span>
                                <a href="{{ $groupToggleUrl('status') }}"
                                    class="mini {{ $groupBy === 'status' ? 'on' : '' }}"
                                    title="{{ __('Raggruppa per stato') }}">Grp</a>
                                <a href="{{ $sortToggleUrl('status') }}"
                                    class="mini {{ $sortBy === 'status' ? 'on' : '' }}"
                                    title="{{ __('Ordina per stato') }}">{{ $sortIcon('status') }}</a>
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
                        $groups = $groupBy !== null ? $groupedIssues : collect([__('Tutti i guasti') => $issues]);
                    @endphp

                    @forelse ($groups as $groupLabel => $groupIssues)
                        @if ($groupBy !== null)
                            <tr class="group-row" data-group-row="g{{ $loop->index }}" tabindex="0" role="button" aria-expanded="true">
                                <td colspan="6"><i class="fa-solid fa-chevron-down group-chevron"></i>{{ $groupLabel }} ({{ $groupIssues->count() }})</td>
                            </tr>
                        @endif

                        @foreach ($groupIssues as $issue)
                            <tr @if ($groupBy !== null) data-groups="g{{ $loop->parent->index }}" @endif>
                                <td>
                                    <div class="vin">
                                        <span class="thumb t{{ ($issue->vehicle_id % 5) + 1 }}"><i
                                                class="fa-solid fa-truck"></i></span>
                                        <div>
                                            <div class="vin-name">{{ $issue->vehicle->brand->name ?? '' }}
                                                {{ $issue->vehicle->carModel->name ?? 'N/A' }}</div>
                                            <div class="vin-sub">{{ $issue->vehicle->internal_code ?? 'N/A' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $issue->description }}</td>
                                <td>{{ $issue->part ?? 'N/A' }}</td>
                                <td>
                                    <x-admin.status-badge :color="$issue->status_color">{{ $issue->status_label }}</x-admin.status-badge>
                                    @if ($issue->spare_parts_badge)
                                        <x-admin.status-badge
                                            :color="$issue->spare_parts_badge['color']">{{ $issue->spare_parts_badge['label'] }}</x-admin.status-badge>
                                    @endif
                                </td>
                                <td>{{ $issue->event_date_formatted ?? 'N/A' }}</td>
                                <td>
                                    <x-admin.row-actions
                                        :show-url="route('admin.issues.show', $issue->id)"
                                        :edit-url="route('admin.issues.edit', $issue->id)"
                                        :delete-target="'#confirmDeleteModal-' . $issue->id" />
                                </td>
                            </tr>
                            <x-admin.delete-modal type="issue" :object="$issue" />
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="6" class="empty">{{ __('Nessun guasto trovato.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif

        @if ($view === 'card')
            {{-- Vista a card raggruppata per veicolo (roadmap 7b), solo
            desktop — su mobile resta sempre la lista piatta sotto,
            indipendentemente dal toggle. Riusa table-desktop-only: stessa
            regola "nascosto sotto 768px", non è una tabella. --}}
            <div class="table-desktop-only">
                <div style="display:flex;flex-direction:column;gap:18px;">
                    @forelse ($groupedIssues ?? [] as $vehicleLabel => $vehicleIssues)
                        <div>
                            <h3 style="font-size:13px;font-weight:600;margin:0 0 8px;color:var(--text-muted);">
                                {{ $vehicleLabel }} ({{ $vehicleIssues->count() }})
                            </h3>
                            <div style="display:flex;flex-direction:column;gap:10px;">
                                @foreach ($vehicleIssues as $issue)
                                    <a href="{{ route('admin.issues.show', $issue->id) }}" class="card-list-item">
                                        <span class="thumb t{{ ($issue->vehicle_id % 5) + 1 }}"><i
                                                class="fa-solid fa-truck"></i></span>
                                        <div class="card-list-item-body">
                                            <div class="card-list-item-title">{{ $issue->description }}</div>
                                            <div class="card-list-item-sub">{{ $issue->event_date_formatted ?? 'N/A' }}</div>
                                            <div class="card-list-item-tag">
                                                <x-admin.status-badge
                                                    :color="$issue->status_color">{{ $issue->status_label }}</x-admin.status-badge>
                                                @if ($issue->spare_parts_badge)
                                                    <x-admin.status-badge
                                                        :color="$issue->spare_parts_badge['color']">{{ $issue->spare_parts_badge['label'] }}</x-admin.status-badge>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="card-list-item-side">
                                            <div class="card-list-item-side-label">{{ __('Parte') }}</div>
                                            <div>{{ $issue->part ?? 'N/A' }}</div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="empty">{{ __('Nessun guasto trovato.') }}</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- Lista a card <768px al posto della tabella con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati di `$issues`
        (non raggruppati — il raggruppamento resta una funzione desktop). --}}
        <div class="card-list-mobile">
            @forelse ($issues as $issue)
                <a href="{{ route('admin.issues.show', $issue->id) }}" class="card-list-item">
                    <span class="thumb t{{ ($issue->vehicle_id % 5) + 1 }}"><i class="fa-solid fa-truck"></i></span>
                    <div class="card-list-item-body">
                        <div class="card-list-item-title">{{ $issue->description }}</div>
                        <div class="card-list-item-sub">{{ $issue->vehicle->internal_code ?? 'N/A' }} ·
                            {{ $issue->event_date_formatted ?? 'N/A' }}</div>
                        <div class="card-list-item-tag">
                            <x-admin.status-badge
                                :color="$issue->status_color">{{ $issue->status_label }}</x-admin.status-badge>
                            @if ($issue->spare_parts_badge)
                                <x-admin.status-badge
                                    :color="$issue->spare_parts_badge['color']">{{ $issue->spare_parts_badge['label'] }}</x-admin.status-badge>
                            @endif
                        </div>
                    </div>
                    <div class="card-list-item-side">
                        <div class="card-list-item-side-label">{{ __('Parte') }}</div>
                        <div>{{ $issue->part ?? 'N/A' }}</div>
                    </div>
                </a>
            @empty
                <p class="empty">{{ __('Nessun guasto trovato.') }}</p>
            @endforelse
        </div>
    </div>
@endsection
