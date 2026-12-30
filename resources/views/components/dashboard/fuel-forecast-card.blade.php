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
                            {{ __('Ultimo: :date', ['date' => $row['last']->format('d/m/Y')]) }}
                            @if ($row['from_fleet'])
                                · {{ __('stima sulla media flotta') }}
                            @endif
                        </div>
                    </div>
                    @if ($row['days_left'] < 0)
                        <span class="badge b-red">{{ trans_choice('{1} a metà da :count giorno|[2,*] a metà da :count giorni', -$row['days_left'], ['count' => -$row['days_left']]) }}</span>
                    @elseif ($row['days_left'] === 0)
                        <span class="badge b-amber">{{ __('a metà oggi') }}</span>
                    @else
                        <span class="badge b-gray">{{ trans_choice('{1} a metà domani|[2,*] a metà tra :count giorni', $row['days_left'], ['count' => $row['days_left']]) }}</span>
                    @endif
                </a>
            @empty
                <p class="empty">{{ __('Nessun mezzo a metà serbatoio per ora.') }}</p>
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
