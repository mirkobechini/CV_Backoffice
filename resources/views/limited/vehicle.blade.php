@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $vehicle->internal_code }}</h1>
            <div class="date">{{ $vehicle->license_plate }}</div>
        </div>
        <a href="{{ route('admin.vehicles.index') }}" class="btn ghost"><i class="fa-solid fa-arrow-left"></i> {{ __('Torna') }}</a>
    </div>
    @if ($issues !== null)
        <div class="form-card">
            <h2>{{ __('Guasti aperti o in lavorazione') }}</h2>
            @include('limited._issue-rows')
        </div>
    @endif
@endsection
