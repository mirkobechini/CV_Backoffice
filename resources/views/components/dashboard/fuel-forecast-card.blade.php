@props(['fuelForecast'])

<div class="dash-card">
    <div class="head">
        <h3><span class="ic" style="background:var(--blue-soft);color:var(--blue)"><i
                    class="fa-solid fa-gas-pump"></i></span>{{ __('Rifornimenti previsti') }}</h3>
    </div>
    <div class="body">
        <div style="max-height:320px; overflow-y:auto;">
            @forelse ($fuelForecast['due'] as $row)
                <a href="{{ route('admin.vehicles.show', $row['vehicle']->id) }}" class="dash-list-item">
                    <div>
                        <div class="name">{{ $row['vehicle']->internal_code }}</div>
                        <div class="meta">
                            {{ __('Ultimo rifornimento: :date', ['date' => $row['last']->format('d/m/Y')]) }}
                        </div>
                    </div>
                    <span class="badge b-amber"><i class="fa-solid fa-gas-pump"></i>
                        {{ $row['vehicle']->fuel_type === 'diesel' ? __('Forse serve gasolio') : __('Forse da rifornire') }}</span>
                </a>
            @empty
                <p class="empty">{{ __('Nessun mezzo da rifornire per ora.') }}</p>
            @endforelse

            @if ($fuelForecast['stale']->isNotEmpty())
                <div class="meta" style="margin:8px 0 4px;">{{ __('Senza rifornimenti da tanto') }}</div>
                @foreach ($fuelForecast['stale'] as $row)
                    <a href="{{ route('admin.vehicles.show', $row['vehicle']->id) }}" class="dash-list-item">
                        <div>
                            <div class="name">{{ $row['vehicle']->internal_code }}</div>
                            <div class="meta">
                                {{ $row['last'] ? __('Ultimo: :date', ['date' => $row['last']->format('d/m/Y')]) : __('Mai registrato') }}
                            </div>
                        </div>
                        <span class="badge b-gray">{{ $row['last'] ? __(':count giorni', ['count' => $row['days_since']]) : '—' }}</span>
                    </a>
                @endforeach
            @endif
        </div>
    </div>
</div>
