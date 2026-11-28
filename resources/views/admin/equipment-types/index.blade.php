@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Attrezzature'), 'url' => route('admin.equipments.index')],
        ['label' => __('Tipi Attrezzature')],
    ]" />
@endsection

@section('content')
    <div class="table-card">
        <div class="toolbar">
            <div class="toolbar-left">
                <h2>{{ __('Elenco tipi') }}</h2>
            </div>
            <div class="filters">
                <form action="{{ route('admin.equipment-types.index') }}" method="GET" class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" placeholder="{{ __('cerca tipo') }}" value="{{ request('q') }}">
                    @if (request('q'))
                        <a href="{{ route('admin.equipment-types.index') }}" class="clear-search"><i
                                class="fa-solid fa-xmark"></i></a>
                    @endif
                </form>
                @can('create', \App\Models\EquipmentType::class)
                    <a href="{{ route('admin.equipment-types.create') }}" class="btn primary">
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
                        <th>{{ __('Prima revisione') }}</th>
                        <th>{{ __('Revisione regolare') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($equipmentTypes as $equipmentType)
                        <tr>
                            <td>
                                <div class="vin">
                                    <span class="thumb t{{ ($equipmentType->id % 5) + 1 }}"><i
                                            class="fa-solid fa-toolbox"></i></span>
                                    <div class="vin-name">{{ $equipmentType->name ?? 'N/A' }}</div>
                                </div>
                            </td>
                            <td>{{ $equipmentType->first_inspection_months_formatted ?? 'N/A' }}</td>
                            <td>{{ $equipmentType->regular_inspection_months_formatted ?? 'N/A' }}</td>
                            <td>
                                <x-admin.row-actions
                                    :show-url="route('admin.equipment-types.show', $equipmentType->id)"
                                    :edit-url="route('admin.equipment-types.edit', $equipmentType->id)"
                                    :delete-target="'#confirmDeleteModal-' . $equipmentType->id" />
                            </td>
                        </tr>
                        <x-admin.delete-modal type="equipmentType" :object="$equipmentType" />
                    @empty
                        <tr>
                            <td colspan="4" class="empty">{{ __('Nessun tipo di attrezzatura trovato.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lista a card <768px al posto della tabella con scroll
        orizzontale (restyle "Saru", ADR §19): stessi dati di
        `$equipmentTypes`. --}}
        <div class="card-list-mobile">
            @forelse ($equipmentTypes as $equipmentType)
                <a href="{{ route('admin.equipment-types.show', $equipmentType->id) }}" class="card-list-item">
                    <span class="thumb t{{ ($equipmentType->id % 5) + 1 }}"><i
                            class="fa-solid fa-toolbox"></i></span>
                    <div class="card-list-item-body">
                        <div class="card-list-item-title">{{ $equipmentType->name ?? 'N/A' }}</div>
                        <div class="card-list-item-sub">
                            {{ __('Prima revisione') }}: {{ $equipmentType->first_inspection_months_formatted ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="card-list-item-side">
                        <div class="card-list-item-side-label">{{ __('Revisione regolare') }}</div>
                        <div>{{ $equipmentType->regular_inspection_months_formatted ?? 'N/A' }}</div>
                    </div>
                </a>
            @empty
                <p class="empty">{{ __('Nessun tipo di attrezzatura trovato.') }}</p>
            @endforelse
        </div>

        @if ($equipmentTypes->hasPages())
            <div class="pagination">
                <span>{{ __('Pagina') }} {{ $equipmentTypes->currentPage() }} / {{ $equipmentTypes->lastPage() }} ·
                    {{ $equipmentTypes->total() }}</span>
                <nav>
                    {{ $equipmentTypes->links() }}
                </nav>
            </div>
        @endif
    </div>
@endsection
