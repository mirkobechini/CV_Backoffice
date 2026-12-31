@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $equipment->name ?: $equipment->equipmentType?->name }}</h1>
            <div class="date">{{ $equipment->vehicle?->internal_code ?? __('Non assegnata') }}</div>
        </div>
        <a href="{{ route('admin.equipments.index') }}" class="btn ghost"><i class="fa-solid fa-arrow-left"></i> {{ __('Torna') }}</a>
    </div>
    <div class="form-card">
        <h2>{{ __('Guasti aperti o in lavorazione') }}</h2>
        @include('limited._issue-rows')
    </div>
@endsection
