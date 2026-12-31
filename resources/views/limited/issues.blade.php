@extends('layouts.app')

@section('content')
    <div class="page-header"><h1>{{ __('Guasti aperti o in lavorazione') }}</h1></div>
    <div class="table-card">
        @forelse ($issues as $issue)
            <a href="{{ route('admin.issues.show', $issue) }}" class="dash-list-item" style="padding:12px 16px;">
                <div>
                    <div class="name">{{ $issue->vehicle?->internal_code }} · {{ $issue->description }}</div>
                    <div class="meta">{{ $issue->event_date?->format('d/m/Y') }}</div>
                </div>
                <span class="badge {{ $issue->status === 'open' ? 'b-red' : 'b-amber' }}">
                    {{ $issue->status === 'open' ? __('Aperto') : __('In lavorazione') }}</span>
            </a>
        @empty
            <p class="empty">{{ __('Nessun guasto aperto.') }}</p>
        @endforelse
    </div>
@endsection
