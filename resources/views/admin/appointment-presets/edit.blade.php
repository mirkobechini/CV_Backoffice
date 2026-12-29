@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[
        ['label' => __('Manutenzione')],
        ['label' => __('Preset appuntamenti'), 'url' => route('admin.appointment-presets.index')],
        ['label' => __('Modifica preset')],
    ]" />
@endsection

@section('content')
    <div class="page-header">
        <h1>{{ __('Modifica preset') }}</h1>
        <a href="{{ route('admin.appointment-presets.index') }}" class="btn ghost">
            <i class="fa-solid fa-arrow-left"></i> {{ __('Annulla') }}
        </a>
    </div>

    <div class="form-card">
        <form autocomplete="off" method="POST" action="{{ route('admin.appointment-presets.update', $preset) }}" data-single-submit="true">
            @csrf
            @method('PUT')
            @include('admin.appointment-presets._form')
            <div class="form-actions">
                <button type="submit" class="btn primary lg" data-loading-text="{{ __('Salvataggio...') }}">
                    <i class="fa-solid fa-check"></i> {{ __('Salva modifiche') }}
                </button>
                <a href="{{ route('admin.appointment-presets.index') }}" class="btn">{{ __('Annulla') }}</a>
            </div>
        </form>
    </div>
@endsection
