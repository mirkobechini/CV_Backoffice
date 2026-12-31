@extends('layouts.app')

@section('breadcrumb')
    <x-admin.breadcrumb :items="[['label' => __('Sistema')], ['label' => __('Permessi')]]" />
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('Permessi') }}</h1>
            <div class="date">{{ $group->name }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.permissions.update') }}" data-single-submit="true">
        @csrf
        @method('PUT')
        <div class="table-card">
            <p class="hint" style="padding:12px 16px 0;">
                {{ __('Il capo ha sempre tutti i permessi. "Solo dati base": sigla, targa, nome attrezzatura, veicolo assegnato e guasti aperti o in lavorazione.') }}
            </p>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Area') }}</th>
                            <th>{{ __('Sottocapo') }}</th>
                            <th>{{ __('Membro') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Support\Permissions::areas() as $area => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                @foreach ($matrix as $role => $levels)
                                    <td>
                                        <select class="select" name="levels[{{ $role }}][{{ $area }}]"
                                            aria-label="{{ $label }} - {{ $role }}">
                                            @foreach (\App\Support\Permissions::levels($area) as $value => $name)
                                                <option value="{{ $value }}" @selected($levels[$area] === $value)>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endforeach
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
