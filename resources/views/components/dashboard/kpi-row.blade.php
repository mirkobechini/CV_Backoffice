@props(['totalVehicles', 'openIssues', 'upcomingDeadlines', 'expiredDeadlines', 'inWorkshopCount', 'expiringEquipment', 'activeInsurancePremiumTotal', 'carWashWashedCount', 'lowFuelCount'])

{{-- Due righe: sopra ciò che richiede un intervento, sotto lo stato della flotta
(sotto i 768px si apre con "Vedi tutti gli indicatori"; toggle via classe e non
`[hidden]`, che il preflight Tailwind rende impossibile da sovrascrivere).
Ogni indicatore compare solo se il ruolo può vedere la sua area. --}}
@php
    $me = auth()->user();
    $pick = fn (array $rows) => array_values(array_filter($rows, fn ($r) => $r[0]));
    $vehicles = [$me->level('vehicles') !== 'none', route('admin.vehicles.index'), 'k1', 'fa-truck', $totalVehicles, __('Veicoli totali')];
    $equipment = [$me->canView('equipment'), route('admin.equipments.index'), 'k6', 'fa-toolbox', $expiringEquipment->count(), __('Attrez. in scadenza')];
    $main = $pick([
        [$me->level('issues') !== 'none', route('admin.issues.index'), 'k2', 'fa-triangle-exclamation', $openIssues->count(), __('Guasti aperti')],
        [$me->canView('deadlines'), route('admin.deadlines.index'), 'k2', 'fa-calendar-xmark', $expiredDeadlines->count(), __('Scadenze scadute')],
        [$me->canView('deadlines'), route('admin.deadlines.index'), 'k3', 'fa-clock', $upcomingDeadlines->count(), __('Scadenze imminenti')],
        [$me->canView('fleet'), route('admin.fuel-logs.index'), 'k3', 'fa-gas-pump', $lowFuelCount, __('Da rifornire')],
    ]);
    $extra = $pick([
        $vehicles,
        [$me->canView('appointments'), route('admin.maintenance-records.index'), 'k5', 'fa-wrench', $inWorkshopCount, __('In officina')],
        [$me->canView('appointments'), route('admin.maintenance-records.car-washes'), 'k6', 'fa-soap', $carWashWashedCount.' / '.$totalVehicles, __('Lavati nel mese')],
        $equipment,
        [$me->canView('deadlines'), route('admin.deadlines.insurances'), 'k7', 'fa-shield-halved', '€ '.number_format($activeInsurancePremiumTotal, 2, ',', '.'), __('Premio assicurativo annuo')],
    ]);
    // Con poco da mostrare una riga sola, senza il toggle.
    if (count($main) + count($extra) <= 4) {
        [$main, $extra] = [array_merge($main, $extra), []];
    }
@endphp
<div class="dash-kpis dash-kpis-main">
    @foreach ($main as [, $url, $color, $icon, $value, $label])
        <a href="{{ $url }}" class="dash-kpi">
            <div class="ic {{ $color }}"><i class="fa-solid {{ $icon }}"></i></div>
            <div class="val">{{ $value }}</div>
            <div class="lbl">{{ $label }}</div>
        </a>
    @endforeach
</div>
@if ($extra)
    <div class="dash-kpis dash-kpis-extra is-collapsed" id="dash-kpis-extra">
        @foreach ($extra as [, $url, $color, $icon, $value, $label])
            <a href="{{ $url }}" class="dash-kpi">
                <div class="ic {{ $color }}"><i class="fa-solid {{ $icon }}"></i></div>
                <div class="val">{{ $value }}</div>
                <div class="lbl">{{ $label }}</div>
            </a>
        @endforeach
    </div>
    <button type="button" class="dash-kpis-toggle" id="dash-kpis-toggle" aria-expanded="false"
        aria-controls="dash-kpis-extra">
        {{ __('Vedi tutti gli indicatori') }} <i class="fa-solid fa-chevron-down"></i>
    </button>
@endif

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.getElementById('dash-kpis-toggle');
            const extra = document.getElementById('dash-kpis-extra');
            if (!toggle || !extra) return;
            toggle.addEventListener('click', function() {
                const isCollapsed = extra.classList.contains('is-collapsed');
                extra.classList.toggle('is-collapsed', !isCollapsed);
                toggle.setAttribute('aria-expanded', isCollapsed ? 'true' : 'false');
                toggle.querySelector('i').classList.toggle('fa-chevron-down', !isCollapsed);
                toggle.querySelector('i').classList.toggle('fa-chevron-up', isCollapsed);
            });
        });
    </script>
@endpush
