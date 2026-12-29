<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentPresetRequest;
use App\Http\Requests\UpdateAppointmentPresetRequest;
use App\Models\AppointmentPreset;
use App\Models\Provider;

class AppointmentPresetController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(AppointmentPreset::class, 'appointmentPreset');
    }

    public function index()
    {
        $presets = AppointmentPreset::with('provider')->ordered()->get();

        return view('admin.appointment-presets.index', compact('presets'));
    }

    public function create()
    {
        return view('admin.appointment-presets.create', ['providers' => Provider::orderBy('name')->get()]);
    }

    public function store(StoreAppointmentPresetRequest $request)
    {
        AppointmentPreset::create($this->data($request));

        return redirect()->route('admin.appointment-presets.index')->with('status', 'Preset creato con successo.');
    }

    public function edit(AppointmentPreset $appointmentPreset)
    {
        return view('admin.appointment-presets.edit', [
            'preset' => $appointmentPreset,
            'providers' => Provider::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateAppointmentPresetRequest $request, AppointmentPreset $appointmentPreset)
    {
        $appointmentPreset->update($this->data($request));

        return redirect()->route('admin.appointment-presets.index')->with('status', 'Preset aggiornato con successo.');
    }

    public function destroy(AppointmentPreset $appointmentPreset)
    {
        $appointmentPreset->delete();

        return redirect()->route('admin.appointment-presets.index')->with('status', 'Preset eliminato con successo.');
    }

    private function data(StoreAppointmentPresetRequest $r): array
    {
        return array_merge($r->validated(), [
            'same_day_return' => $r->boolean('same_day_return'),
            'sort_order' => (int) $r->input('sort_order', 0),
        ]);
    }
}
