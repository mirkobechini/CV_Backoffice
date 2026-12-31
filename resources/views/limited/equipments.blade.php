@extends('layouts.app')

@section('content')
    <div class="page-header"><h1>{{ __('Attrezzature') }}</h1></div>
    <div class="table-card">
        @forelse ($equipments as $equipment)
            <a href="{{ route('admin.equipments.show', $equipment) }}" class="dash-list-item" style="padding:12px 16px;">
                <div>
                    <div class="name">{{ $equipment->name ?: $equipment->equipmentType?->name }}</div>
                    <div class="meta">{{ $equipment->vehicle?->internal_code ?? __('Non assegnata') }}</div>
                </div>
            </a>
        @empty
            <p class="empty">{{ __('Nessuna attrezzatura.') }}</p>
        @endforelse
    </div>
@endsection
