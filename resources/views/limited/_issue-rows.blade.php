@forelse ($issues as $issue)
    <div class="dash-list-item">
        <div>
            <div class="name">{{ $issue->description }}</div>
            <div class="meta">{{ $issue->event_date?->format('d/m/Y') }}</div>
        </div>
        <span class="badge {{ $issue->status === 'open' ? 'b-red' : 'b-amber' }}">
            {{ $issue->status === 'open' ? __('Aperto') : __('In lavorazione') }}</span>
    </div>
@empty
    <p class="empty">{{ __('Nessun guasto aperto.') }}</p>
@endforelse
