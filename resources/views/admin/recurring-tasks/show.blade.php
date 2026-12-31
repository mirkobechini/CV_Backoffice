@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[['label' => __('Dashboard'), 'url' => route('dashboard')], ['label' => $status['title']]]" />
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $status['title'] }}</h1>
            <div class="date">{{ __('Entro il :date', ['date' => $status['due']->format('d/m/Y')]) }} ·
                {{ $status['done'] }} / {{ $status['total'] }}</div>
        </div>
        <a href="{{ route('dashboard') }}" class="btn ghost"><i class="fa-solid fa-arrow-left"></i>
            {{ __('Torna') }}</a>
    </div>

    <div class="form-card">
        <form method="POST" action="{{ route('admin.recurring-tasks.check', $status['key']) }}" data-single-submit="true">
            @csrf
            @forelse ($vehicles as $vehicle)
                @php $check = $checks->get($vehicle->id); @endphp
                <label class="dash-list-item">
                    <span>
                        <input type="checkbox" name="vehicles[]" value="{{ $vehicle->id }}" @checked($check)>
                        <strong>{{ $vehicle->internal_code }}</strong>
                        <span class="meta">{{ $vehicle->license_plate }}</span>
                    </span>
                    @if ($check)
                        <span class="meta">{{ $check->user?->name }} · {{ $check->created_at->format('d/m/Y H:i') }}</span>
                    @endif
                </label>
            @empty
                <p class="empty">{{ __('Nessun mezzo da controllare.') }}</p>
            @endforelse
            <div class="form-actions">
                <button type="submit" class="btn primary">{{ __('Salva') }}</button>
            </div>
        </form>
    </div>
@endsection
