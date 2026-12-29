<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AdminOnlyAccess;
use App\Models\MaintenanceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentPresetRequest extends FormRequest
{
    use AdminOnlyAccess;

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'activity_type' => ['required', Rule::in(MaintenanceRecord::ACTIVITY_TYPES)],
            'provider_id' => 'nullable|integer|exists:providers,id',
            'cost' => 'nullable|numeric|min:0|max:99999999',
            'notes' => 'nullable|string|max:2000',
            'same_day_return' => 'boolean',
            'sort_order' => 'nullable|integer|min:0|max:65535',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Il nome è obbligatorio.',
            'name.max' => 'Il nome non può superare i 100 caratteri.',
            'activity_type.required' => 'Il tipo attività è obbligatorio.',
            'activity_type.in' => 'Il tipo attività selezionato non è valido.',
            'provider_id.exists' => "L'officina selezionata non esiste.",
            'cost.numeric' => 'Il costo deve essere un numero.',
            'cost.min' => 'Il costo non può essere negativo.',
            'notes.max' => 'Le note non possono superare i 2000 caratteri.',
        ];
    }
}
