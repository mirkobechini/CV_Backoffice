@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Flotta')],
        ['label' => __('Tipi di veicoli')],
    ]" />
@endsection

@section('content')
    <div class="table-card">
        <div class="toolbar">
            <div class="toolbar-left">
                <h2>{{ __('Elenco tipi') }}</h2>
            </div>
            <div class="filters">
                <form action="{{ route('admin.vehicle-types.index') }}" method="GET" class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" placeholder="{{ __('cerca tipo') }}" value="{{ request('q') }}">
                    @if (request('q'))
                        <a href="{{ route('admin.vehicle-types.index') }}" class="clear-search"><i
                                class="fa-solid fa-xmark"></i></a>
                    @endif
                </form>
                @can('create', \App\Models\VehicleType::class)
                    <a href="{{ route('admin.vehicle-types.create') }}" class="btn primary">
                        <i class="fa-solid fa-plus"></i> {{ __('Nuovo tipo') }}
                    </a>
                @endcan
            </div>
        </div>

        <div class="table-responsive table-desktop-only">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Nome') }}</th>
                        <th>{{ __('Revisione Ossigeno') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehicleTypes as $vehicleType)
                        <tr>
                            <td>
                                <div class="vin">
                                    <span class="thumb t{{ ($vehicleType->id % 5) + 1 }}"><i
                                            class="fa-solid fa-truck"></i></span>
                                    <div class="vin-name">{{ $vehicleType->name }}</div>
                                </div>
                            </td>
                            <td>
                                @if ($vehicleType->needs_oxygen_check)
                                    <span class="badge b-green"><i class="fa-solid fa-check"></i>
                                        {{ __('Richiesta') }}</span>
                                @else
                                    <span class="badge b-gray"><i class="fa-solid fa-xmark"></i>
                                        {{ __('Non richiesta') }}</span>
                                @endif
                            </td>
                            <td>
                                <x-admin.row-actions
                                    :show-url="route('admin.vehicle-types.show', $vehicleType->id)"
                                    :edit-url="route('admin.vehicle-types.edit', $vehicleType->id)"
                                    :delete-target="'#confirmDeleteModal-' . $vehicleType->id" />
                            </td>
                        </tr>
                        <x-admin.delete-modal type="vehicleType" :object="$vehicleType" />
                    @empty
                        <tr>
                            <td colspan="3" class="empty">{{ __('Nessun tipo di veicolo trovato.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lista a card <768px al posto della tabella con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati di
        `$vehicleTypes`. --}}
        <div class="card-list-mobile">
            @forelse ($vehicleTypes as $vehicleType)
                <a href="{{ route('admin.vehicle-types.show', $vehicleType->id) }}" class="card-list-item">
                    <span class="thumb t{{ ($vehicleType->id % 5) + 1 }}"><i class="fa-solid fa-truck"></i></span>
                    <div class="card-list-item-body">
                        <div class="card-list-item-title">{{ $vehicleType->name }}</div>
                        <div class="card-list-item-tag">
                            @if ($vehicleType->needs_oxygen_check)
                                <span class="badge b-green"><i class="fa-solid fa-check"></i>
                                    {{ __('Revisione ossigeno richiesta') }}</span>
                            @else
                                <span class="badge b-gray"><i class="fa-solid fa-xmark"></i>
                                    {{ __('Revisione ossigeno non richiesta') }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="empty">{{ __('Nessun tipo di veicolo trovato.') }}</p>
            @endforelse
        </div>

        @if ($vehicleTypes->hasPages())
            <div class="pagination">
                <span>{{ __('Pagina') }} {{ $vehicleTypes->currentPage() }} / {{ $vehicleTypes->lastPage() }} ·
                    {{ $vehicleTypes->total() }}</span>
                <nav>
                    {{ $vehicleTypes->links() }}
                </nav>
            </div>
        @endif
    </div>
@endsection
