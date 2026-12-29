@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Manutenzione')],
        ['label' => __('Preset appuntamenti')],
    ]" />
@endsection

@section('content')
    <div class="table-card">
        <div class="toolbar">
            <div class="toolbar-left">
                <h2>{{ __('Preset appuntamenti') }}</h2>
            </div>
            <div class="filters">
                @can('create', \App\Models\AppointmentPreset::class)
                    <a href="{{ route('admin.appointment-presets.create') }}" class="btn primary">
                        <i class="fa-solid fa-plus"></i> {{ __('Nuovo preset') }}
                    </a>
                @endcan
            </div>
        </div>
        <p class="hint" style="padding:0 16px;">
            {{ __('I preset compaiono nel menu "Nuovo appuntamento" e precompilano il form.') }}</p>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Nome') }}</th>
                        <th>{{ __('Tipo attività') }}</th>
                        <th>{{ __('Officina') }}</th>
                        <th>{{ __('Costo') }}</th>
                        <th>{{ __('Rientro in giornata') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presets as $preset)
                        <tr>
                            <td>{{ $preset->name }}</td>
                            <td>{{ $preset->activity_type }}</td>
                            <td>{{ $preset->provider?->name ?? '—' }}</td>
                            <td>{{ $preset->cost !== null ? '€ '.number_format((float) $preset->cost, 2, ',', '.') : '—' }}</td>
                            <td>{{ $preset->same_day_return ? __('Sì') : __('No') }}</td>
                            <td>
                                <x-admin.row-actions
                                    :edit-url="route('admin.appointment-presets.edit', $preset)"
                                    :delete-target="'#confirmDeleteModal-' . $preset->id" />
                            </td>
                        </tr>
                        <x-admin.delete-modal type="appointmentPreset" :object="$preset" />
                    @empty
                        <tr>
                            <td colspan="6" class="empty">{{ __('Nessun preset. Creane uno, es. "Lavaggio".') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
