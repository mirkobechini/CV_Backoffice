@props(['tasks'])

@if ($tasks->isNotEmpty())
    <div class="dash-card">
        <div class="head">
            <h3><span class="ic" style="background:var(--primary-soft);color:var(--primary)"><i
                        class="fa-solid fa-list-check"></i></span>{{ __('Da fare') }}</h3>
            <a href="{{ route('admin.recurring-tasks.index') }}" class="meta">{{ __('Gestisci') }}</a>
        </div>
        <div class="body">
            {{-- Prima le scadute, in fondo le completate. --}}
            @foreach ($tasks->sortBy(fn ($t) => $t['missing']->isEmpty() ? 2 : ($t['overdue'] ? 0 : 1)) as $task)
                <a href="{{ $task['url'] }}" class="dash-list-item">
                    <div>
                        <div class="name"><i class="fa-solid {{ $task['icon'] }}"></i> {{ $task['title'] }}</div>
                        <div class="meta">
                            {{ $task['done'] }} / {{ $task['total'] }} ·
                            {{ __('entro il :date', ['date' => $task['due']->format('d/m')]) }}
                            @if ($task['missing']->isNotEmpty())
                                · {{ __('mancano:') }} {{ $task['missing']->take(5)->pluck('internal_code')->join(', ') }}{{ $task['missing']->count() > 5 ? '…' : '' }}
                            @endif
                        </div>
                    </div>
                    @if ($task['missing']->isEmpty())
                        <span class="badge b-green">{{ __('fatto') }}</span>
                    @elseif ($task['overdue'])
                        <span class="badge b-red">{{ __('in ritardo') }}</span>
                    @else
                        <span class="badge b-amber">{{ __('da fare') }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endif
