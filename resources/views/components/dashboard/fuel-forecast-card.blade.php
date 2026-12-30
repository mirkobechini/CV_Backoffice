@props(['fuelForecast'])

<div class="dash-card">
    <div class="head">
        <h3><span class="ic" style="background:var(--blue-soft);color:var(--blue)"><i
                    class="fa-solid fa-gas-pump"></i></span>{{ __('Rifornimenti previsti') }}</h3>
    </div>
    <div class="body">
        <div style="max-height:260px; overflow-y:auto;">
            @forelse ($fuelForecast as $row)
                <a href="{{ route('admin.vehicles.show', $row['vehicle']->id) }}" class="dash-list-item">
                    <div>
                        <div class="name">{{ $row['vehicle']->internal_code }}</div>
                        <div class="meta">
                            {{ __('Ultimo: :date', ['date' => $row['last']->format('d/m/Y')]) }} ·
                            {{ trans_choice('{1} circa ogni giorno|[2,*] circa ogni :count giorni', $row['every'], ['count' => $row['every']]) }}
                        </div>
                    </div>
                    @if ($row['days_left'] < 0)
                        <span class="badge b-red">{{ trans_choice('{1} in ritardo di :count giorno|[2,*] in ritardo di :count giorni', -$row['days_left'], ['count' => -$row['days_left']]) }}</span>
                    @elseif ($row['days_left'] === 0)
                        <span class="badge b-amber">{{ __('oggi') }}</span>
                    @else
                        <span class="badge b-gray">{{ trans_choice('{1} domani|[2,*] tra :count giorni', $row['days_left'], ['count' => $row['days_left']]) }}</span>
                    @endif
                </a>
            @empty
                <p class="empty">{{ __('Nessun rifornimento previsto nei prossimi giorni.') }}</p>
            @endforelse
        </div>
    </div>
</div>
