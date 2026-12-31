@extends('layouts.app')

@section('content')
    <div class="page-header"><h1>{{ __('Veicoli') }}</h1></div>
    <div class="table-card">
        @forelse ($vehicles as $vehicle)
            <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="dash-list-item" style="padding:12px 16px;">
                <div>
                    <div class="name">{{ $vehicle->internal_code }}</div>
                    <div class="meta">{{ $vehicle->license_plate }}</div>
                </div>
                @if ($vehicle->open_count && auth()->user()->level('issues') !== 'none')
                    <span class="badge b-red">{{ trans_choice('{1} :count guasto|[2,*] :count guasti', $vehicle->open_count, ['count' => $vehicle->open_count]) }}</span>
                @endif
            </a>
        @empty
            <p class="empty">{{ __('Nessun veicolo.') }}</p>
        @endforelse
    </div>
@endsection
