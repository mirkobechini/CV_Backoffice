@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Manutenzione')],
        ['label' => __('Officine')],
    ]" />
@endsection

@section('content')
    @php
        $typeBadge = fn($type) => match ($type) {
            'Meccanico' => 'b-blue',
            'Elettrauto' => 'b-green',
            'Gommista' => 'b-purple',
            'Lavaggio' => 'b-blue',
            'Allestitore' => 'b-purple',
            'Vetri' => 'b-green',
            'Carrozziere' => 'b-gray',
            'Centro Revisioni' => 'b-amber',
            default => 'b-gray',
        };
    @endphp

    <div class="table-card">
        <div class="toolbar">
            <div class="toolbar-left">
                <h2>{{ __('Elenco officine') }}</h2>
                @php
                    $usageFilterUrl = fn($usage) => route('admin.providers.index', array_merge(request()->except(['usage_filter', 'page']), $usage === 'all' ? [] : ['usage_filter' => $usage]));
                @endphp
                <div class="filters">
                    <a href="{{ $usageFilterUrl('all') }}"
                        class="chip {{ $usageFilter === 'all' ? 'on' : '' }}">{{ __('Tutte') }}</a>
                    <a href="{{ $usageFilterUrl('vehicles') }}"
                        class="chip {{ $usageFilter === 'vehicles' ? 'on' : '' }}">{{ __('Usate per veicoli') }}</a>
                    <a href="{{ $usageFilterUrl('equipment') }}"
                        class="chip {{ $usageFilter === 'equipment' ? 'on' : '' }}">{{ __('Usate per attrezzature') }}</a>
                </div>
            </div>
            <div class="filters">
                <form action="{{ route('admin.providers.index') }}" method="GET" class="search">
                    @foreach (request()->except('q', 'page') as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" placeholder="{{ __('cerca nome o indirizzo') }}"
                        value="{{ request('q') }}">
                    @if (request('q'))
                        <a href="{{ route('admin.providers.index') }}" class="clear-search"><i
                                class="fa-solid fa-xmark"></i></a>
                    @endif
                </form>
                <a href="{{ route('admin.csv.export', 'providers') }}" class="btn" title="{{ __('Scarica CSV') }}">
                    <i class="fa-solid fa-download"></i> CSV
                </a>
                @can('create', \App\Models\Provider::class)
                    <a href="{{ route('admin.providers.create') }}" class="btn primary">
                        <i class="fa-solid fa-plus"></i> {{ __('Nuova officina') }}
                    </a>
                @endcan
            </div>
        </div>

        <div class="table-responsive table-desktop-only">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Nome') }}</th>
                        <th>{{ __('Contatti') }}</th>
                        <th>{{ __('Indirizzo') }}</th>
                        <th>{{ __('Tipo') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($providers as $provider)
                        <tr>
                            <td>
                                <div class="vin">
                                    <span class="thumb t{{ ($provider->id % 5) + 1 }}"><i
                                            class="fa-solid fa-wrench"></i></span>
                                    <div class="vin-name">{{ $provider->name }}</div>
                                </div>
                            </td>
                            <td>
                                @php($contactParts = array_filter(array_map('trim', explode('·', $provider->contact_info ?? ''))))
                                @if (count($contactParts) > 1)
                                    {{ $contactParts[0] }}
                                    <div class="cell-sub">{{ implode(' · ', array_slice($contactParts, 1)) }}</div>
                                @else
                                    {{ $provider->contact_info ?: '—' }}
                                @endif
                            </td>
                            <td>{{ $provider->address ?: '—' }}</td>
                            <td>
                                @if ($provider->type)
                                    <span class="badge {{ $typeBadge($provider->type) }}">{{ $provider->type }}</span>
                                @else
                                    <span class="badge b-gray">—</span>
                                @endif
                            </td>
                            <td>
                                <x-admin.row-actions
                                    :show-url="route('admin.providers.show', $provider->id)"
                                    :edit-url="route('admin.providers.edit', $provider->id)"
                                    :delete-target="'#confirmDeleteModal-' . $provider->id" />
                            </td>
                        </tr>
                        <x-admin.delete-modal type="provider" :object="$provider" />
                    @empty
                        <tr>
                            <td colspan="5" class="empty">{{ __('Nessuna officina trovata.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lista a card <768px al posto della tabella con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati di `$providers`. --}}
        <div class="card-list-mobile">
            @forelse ($providers as $provider)
                <a href="{{ route('admin.providers.show', $provider->id) }}" class="card-list-item">
                    <span class="thumb t{{ ($provider->id % 5) + 1 }}"><i class="fa-solid fa-wrench"></i></span>
                    <div class="card-list-item-body">
                        <div class="card-list-item-title">{{ $provider->name }}</div>
                        <div class="card-list-item-sub">{{ $provider->address ?: ($provider->contact_info ?: '—') }}
                        </div>
                        <div class="card-list-item-tag">
                            @if ($provider->type)
                                <span class="badge {{ $typeBadge($provider->type) }}">{{ $provider->type }}</span>
                            @else
                                <span class="badge b-gray">—</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="empty">{{ __('Nessuna officina trovata.') }}</p>
            @endforelse
        </div>

        @if ($providers->hasPages())
            <div class="pagination">
                <span>{{ __('Pagina') }} {{ $providers->currentPage() }} / {{ $providers->lastPage() }} ·
                    {{ $providers->total() }}</span>
                <nav>
                    {{ $providers->links() }}
                </nav>
            </div>
        @endif
    </div>
@endsection
