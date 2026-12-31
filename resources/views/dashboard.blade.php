@extends('layouts.app')

@php
    // Saluto in base all'ora del giorno + nome di battesimo (restyle "Saru",
    // ADR §19), ispirato al mockup validato con Mirko.
    $greetingHour = now()->hour;
    $greeting = match (true) {
        $greetingHour < 12 => __('Buongiorno'),
        $greetingHour < 18 => __('Buon pomeriggio'),
        default => __('Buonasera'),
    };
    $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name;

    $attentionCount = $expiredDeadlines->count() + $staleVehiclesCount;
    // Un membro semplice vede solo le card di Veicoli/Attrezzature (guasti
    // aperti veicolo+attrezzatura, completezza equipaggiamento): il resto
    // (scadenze, lavaggi, in officina, cambio gomme stagionale) è
    // gestione/reportistica non sua (segnalato da Mirko 2026-11-28).
    $isManager = auth()->user()?->isManager();
    $me = auth()->user();
    $see = fn (string $area) => $me->canView($area);
    $any = fn (string $area) => $me->level($area) !== 'none';
@endphp

@section('content')

    {{-- Header: saluto + data odierna + azione rapida --}}
    <div class="page-header">
        <div>
            <div class="date">{{ __('Oggi,') }} {{ now()->translatedFormat('l j F Y') }}</div>
            <h1>{{ $greeting }}, {{ $firstName }} 👋</h1>
        </div>
        {{-- Nascosto <768px: duplica il FAB "+" già nella bottom nav (restyle
        "Saru", ADR §19). --}}
        @if (auth()->user()->isManager())
        <div class="dropdown page-header-quick-add">
            <button type="button" class="btn primary" data-bs-toggle="dropdown" data-bs-auto-close="true"
                aria-expanded="false">
                <i class="fa-solid fa-plus"></i> {{ __('Nuovo') }}
                <i class="fa-solid fa-chevron-down" style="font-size:10px;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                @can('create', \App\Models\Vehicle::class)
                <li><a class="dropdown-item" href="{{ route('admin.vehicles.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--primary-soft);color:var(--primary);"><i
                                class="fa-solid fa-truck"></i></span>
                        {{ __('Nuovo veicolo') }}</a></li>
                @endcan
                @can('create', \App\Models\Issue::class)
                <li><a class="dropdown-item" href="{{ route('admin.issues.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--red-soft);color:var(--red);"><i
                                class="fa-solid fa-triangle-exclamation"></i></span>
                        {{ __('Nuovo guasto') }}</a></li>
                @endcan
                @can('create', \App\Models\FuelLog::class)
                <li><a class="dropdown-item" href="{{ route('admin.fuel-logs.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--blue-soft);color:var(--blue);"><i
                                class="fa-solid fa-gas-pump"></i></span>
                        {{ __('Nuovo rifornimento') }}</a></li>
                @endcan
                @can('create', \App\Models\MaintenanceRecord::class)
                <li><a class="dropdown-item" href="{{ route('admin.maintenance-records.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--amber-soft);color:var(--amber);"><i
                                class="fa-solid fa-calendar-check"></i></span>
                        {{ __('Nuovo appuntamento') }}</a></li>
                @endcan
                <x-admin.appointment-preset-links variant="dropdown" />
                @can('create', \App\Models\EquipmentIssue::class)
                <li><a class="dropdown-item" href="{{ route('admin.equipment-issues.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--red-soft);color:var(--red);"><i
                                class="fa-solid fa-screwdriver-wrench"></i></span>
                        {{ __('Nuovo guasto attrezzatura') }}</a></li>
                @endcan
                @can('create', \App\Models\EquipmentMaintenanceRecord::class)
                <li><a class="dropdown-item" href="{{ route('admin.equipment-maintenance-records.create') }}"
                        style="display:flex;align-items:center;gap:10px;">
                        <span class="dropdown-item-icon" style="background:var(--amber-soft);color:var(--amber);"><i
                                class="fa-solid fa-calendar-plus"></i></span>
                        {{ __('Nuovo appuntamento attrezzatura') }}</a></li>
                @endcan
            </ul>
        </div>
        @endif
    </div>

    @if ($attentionCount > 0)
        <div class="dash-attention-banner">
            <div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div class="body">
                <div class="title">
                    {{ trans_choice(':count cosa richiede attenzione oggi|:count cose richiedono attenzione oggi', $attentionCount, ['count' => $attentionCount]) }}
                </div>
                <div class="sub">
                    @if ($expiredDeadlines->count() > 0 && $staleVehiclesCount > 0)
                        {{ trans_choice(':count scadenza già scaduta|:count scadenze già scadute', $expiredDeadlines->count(), ['count' => $expiredDeadlines->count()]) }},
                        {{ trans_choice(':count veicolo fermo da tempo senza registrazioni|:count veicoli fermi da tempo senza registrazioni', $staleVehiclesCount, ['count' => $staleVehiclesCount]) }}
                    @elseif ($expiredDeadlines->count() > 0)
                        {{ trans_choice(':count scadenza già scaduta|:count scadenze già scadute', $expiredDeadlines->count(), ['count' => $expiredDeadlines->count()]) }}
                    @else
                        {{ trans_choice(':count veicolo fermo da tempo senza registrazioni|:count veicoli fermi da tempo senza registrazioni', $staleVehiclesCount, ['count' => $staleVehiclesCount]) }}
                    @endif
                </div>
            </div>
            <a href="{{ route('admin.deadlines.index') }}" class="btn outline-solid">{{ __('Vedi tutto') }}</a>
        </div>
    @endif

    @if (auth()->user()->isManager() && ! auth()->user()->hasTwoFactorEnabled())
        <div class="alert warning" style="margin-bottom:16px;">
            <div style="width:100%; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                <div>
                    <strong>{{ __('Consigliato: attiva il 2FA') }}</strong>
                    <p style="margin:4px 0 0;">
                        {{ __('Il tuo ruolo ha accesso ampio ai dati della flotta: proteggi il tuo account con un secondo fattore.') }}
                    </p>
                </div>
                <a href="{{ route('profile.edit') }}" class="btn outline-solid">{{ __('Vai alle impostazioni') }}</a>
            </div>
        </div>
    @endif

    <x-dashboard.kpi-row :total-vehicles="$totalVehicles" :open-issues="$openIssues"
        :upcoming-deadlines="$upcomingDeadlines" :expired-deadlines="$expiredDeadlines"
        :in-workshop-count="$inWorkshopCount" :expiring-equipment="$expiringEquipment"
        :active-insurance-premium-total="$activeInsurancePremiumTotal"
        :car-wash-washed-count="$carWashWashedCount" :low-fuel-count="$fuelForecast['due']->count()" />

    {{-- 3 colonne fisse come nel mockup (restyle "Saru", ADR §19), al posto
         delle righe impilate a coppie — col.1 guasti + scadenze (tenute
         insieme), col.2 appuntamenti/officina/attrezzature, col.3 stato
         generale/completezza. --}}
    <div class="dash-columns">
        <div class="dash-col">
            <x-dashboard.recurring-tasks-card :tasks="$recurringTasks" />
            @if ($any('issues'))
                <x-dashboard.open-issues-card :open-issues="$openIssues" />
            @endif
            @if ($any('equipment'))
                <x-dashboard.open-equipment-issues-card :open-equipment-issues="$openEquipmentIssues" />
            @endif
            @if ($see('deadlines'))
                <x-dashboard.upcoming-deadlines-card :upcoming-deadlines="$upcomingDeadlines" />
                <x-dashboard.expired-deadlines-card :expired-deadlines="$expiredDeadlines" />
            @endif
        </div>
        @if ($see('appointments') || $see('equipment'))
            <div class="dash-col">
                @if ($see('appointments'))
                    <x-dashboard.upcoming-appointments-card :upcoming-appointments="$upcomingAppointments" />
                @endif
                @if ($see('equipment'))
                    <x-dashboard.upcoming-equipment-appointments-card
                        :upcoming-equipment-appointments="$upcomingEquipmentAppointments" />
                @endif
                @if ($see('appointments'))
                    <x-dashboard.in-workshop-card :in-workshop-records="$inWorkshopRecords" />
                @endif
                @if ($see('equipment'))
                    <x-dashboard.expiring-equipment-card :expiring-equipment="$expiringEquipment" />
                @endif
            </div>
        @endif
        <div class="dash-col">
            @if ($see('equipment'))
                <x-dashboard.equipment-completeness-card :total-vehicles="$totalVehicles"
                    :incomplete-vehicles="$incompleteVehicles" />
            @endif
            @if ($see('tires'))
                <x-dashboard.tire-season-card :tire-season-expected="$tireSeasonExpected"
                    :tire-season-next-switch="$tireSeasonNextSwitch"
                    :tire-season-compliant-count="$tireSeasonCompliantCount"
                    :tire-season-pending="$tireSeasonPending" :tire-season-overdue="$tireSeasonOverdue" />
            @endif
            @if ($see('fleet'))
                <x-dashboard.fuel-forecast-card :fuel-forecast="$fuelForecast" />
            @endif
            @if ($see('appointments'))
                <x-dashboard.car-wash-card :car-wash-total="$carWashTotal" :car-wash-washed-count="$carWashWashedCount"
                    :car-wash-missing-vehicles="$carWashMissingVehicles" :car-wash-records="$carWashRecords" />
            @endif
        </div>
    </div>
@endsection
