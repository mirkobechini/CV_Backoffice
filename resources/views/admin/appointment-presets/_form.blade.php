@php $p = $preset ?? null; @endphp
<div class="form-section">
    <h2><span class="num">1</span> {{ __('Preset') }}</h2>
    <div class="row2">
        <div class="field">
            <label for="name">{{ __('Nome') }} <span class="req">*</span></label>
            <input type="text" class="input @error('name') is-invalid @enderror" id="name" name="name"
                value="{{ old('name', $p?->name) }}" placeholder="{{ __('es. Lavaggio') }}" required
                aria-describedby="name-error">
            @error('name')<div class="field-error" id="name-error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="activity_type">{{ __('Tipo attività') }} <span class="req">*</span></label>
            <select class="select @error('activity_type') is-invalid @enderror" id="activity_type" name="activity_type"
                required aria-describedby="activity_type-error">
                @foreach (\App\Models\MaintenanceRecord::ACTIVITY_TYPES as $t)
                    <option value="{{ $t }}" @selected(old('activity_type', $p?->activity_type) === $t)>{{ $t }}</option>
                @endforeach
            </select>
            @error('activity_type')<div class="field-error" id="activity_type-error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="row2">
        <div class="field">
            <label for="provider_id">{{ __('Officina') }}</label>
            <select class="select @error('provider_id') is-invalid @enderror" id="provider_id" name="provider_id"
                aria-describedby="provider_id-error">
                <option value="">{{ __('Nessuna (si sceglie al momento)') }}</option>
                @foreach ($providers as $prov)
                    <option value="{{ $prov->id }}" @selected((string) old('provider_id', $p?->provider_id) === (string) $prov->id)>{{ $prov->name }}</option>
                @endforeach
            </select>
            @error('provider_id')<div class="field-error" id="provider_id-error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="cost">{{ __('Costo tipico (€)') }}</label>
            <input type="number" step="0.01" min="0" class="input @error('cost') is-invalid @enderror" id="cost"
                name="cost" value="{{ old('cost', $p?->cost) }}" aria-describedby="cost-error">
            @error('cost')<div class="field-error" id="cost-error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="field">
        <label for="notes">{{ __('Note') }}</label>
        <textarea class="input @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3"
            aria-describedby="notes-error">{{ old('notes', $p?->notes) }}</textarea>
        @error('notes')<div class="field-error" id="notes-error">{{ $message }}</div>@enderror
    </div>
    <div class="row2">
        <div class="field">
            <label for="sort_order">{{ __('Ordine nel menu') }}</label>
            <input type="number" min="0" class="input @error('sort_order') is-invalid @enderror" id="sort_order"
                name="sort_order" value="{{ old('sort_order', $p?->sort_order ?? 0) }}" aria-describedby="sort_order-error">
            @error('sort_order')<div class="field-error" id="sort_order-error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>
                <input type="hidden" name="same_day_return" value="0">
                <input type="checkbox" name="same_day_return" value="1" @checked(old('same_day_return', $p?->same_day_return))>
                {{ __('Rientro in giornata (data rientro = data appuntamento)') }}
            </label>
            <div class="hint">{{ __("La data dell'appuntamento viene sempre precompilata con oggi.") }}</div>
        </div>
    </div>
</div>
