@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Manutenzione')],
        ['label' => __('Preset appuntamenti'), 'url' => route('admin.appointment-presets.index')],
        ['label' => __('Nuovo preset')],
    ]" />
@endsection

@section('content')
    <div class="page-header">
        <h1>{{ __('Aggiungi nuovo preset') }}</h1>
        <a href="{{ route('admin.appointment-presets.index') }}" class="btn ghost">
            <i class="fa-solid fa-arrow-left"></i> {{ __('Annulla') }}
        </a>
    </div>

    <div class="form-card">
        <form autocomplete="off" method="POST" action="{{ route('admin.appointment-presets.store') }}" data-single-submit="true">
            @csrf
            
            @include('admin.appointment-presets._form')
            <div class="form-actions">
                <button type="submit" class="btn primary lg" data-loading-text="{{ __('Salvataggio...') }}">
                    <i class="fa-solid fa-check"></i> {{ __('Aggiungi preset') }}
                </button>
                <a href="{{ route('admin.appointment-presets.index') }}" class="btn">{{ __('Annulla') }}</a>
            </div>
        </form>
    </div>
@endsection
