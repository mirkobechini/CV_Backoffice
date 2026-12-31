@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[['label' => __('Manutenzione')], ['label' => __('Attività periodiche')]]" />
@endsection

@section('content')
    <div class="page-header">
        <h1>{{ __('Attività periodiche') }}</h1>
    </div>

    <form method="POST" action="{{ route('admin.recurring-tasks.update') }}" data-single-submit="true">
        @csrf
        @method('PUT')
        <div class="table-card">
            <p class="hint" style="padding:12px 16px 0;">
                {{ __('Le attività attive compaiono in dashboard a capo e sottocapo. "Entro giorni" conta dall\'inizio del periodo: vuoto = fino alla fine.') }}
            </p>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Attiva') }}</th>
                            <th>{{ __('Attività') }}</th>
                            <th>{{ __('Ripetizione') }}</th>
                            <th>{{ __('Entro giorni') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Services\RecurringTaskService::definitions() as $key => $def)
                            @php $s = $settings[$key]; @endphp
                            <tr>
                                <td>
                                    <input type="hidden" name="tasks[{{ $key }}][enabled]" value="0">
                                    <input type="checkbox" id="task-{{ $key }}" name="tasks[{{ $key }}][enabled]"
                                        value="1" @checked(old("tasks.$key.enabled", $s->enabled))>
                                </td>
                                <td><label for="task-{{ $key }}"><i class="fa-solid {{ $def['icon'] }}"></i>
                                        {{ $def['title'] }}</label></td>
                                <td>
                                    <select class="select" name="tasks[{{ $key }}][period]"
                                        aria-label="{{ __('Ripetizione') }}: {{ $def['title'] }}">
                                        @foreach (\App\Services\RecurringTaskService::periods() as $value => $label)
                                            <option value="{{ $value }}" @selected(old("tasks.$key.period", $s->period) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" class="input @error("tasks.$key.due_days") is-invalid @enderror"
                                        name="tasks[{{ $key }}][due_days]" min="1" max="366"
                                        value="{{ old("tasks.$key.due_days", $s->due_days) }}"
                                        aria-label="{{ __('Entro giorni') }}: {{ $def['title'] }}">
                                    @error("tasks.$key.due_days")<div class="field-error">{{ $message }}</div>@enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn primary">{{ __('Salva') }}</button>
        </div>
    </form>
@endsection
