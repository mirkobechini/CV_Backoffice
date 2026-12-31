<?php

namespace App\Support;

use App\Models\Equipment;
use App\Models\Issue;
use App\Models\Vehicle;

/**
 * Pagine per il livello "solo dati base": contengono soltanto sigla, targa,
 * nome attrezzatura, veicolo e guasti aperti o in lavorazione. Pagine a sé
 * (non le complete con parti nascoste) perché nulla possa sfuggire.
 */
class LimitedViews
{
    public static function vehicles()
    {
        $vehicles = Vehicle::forCurrentUser()
            ->withCount(['issues as open_count' => fn ($q) => $q->open()])
            ->orderBy('internal_code')
            ->get(['id', 'internal_code', 'license_plate']);

        return view('limited.vehicles', compact('vehicles'));
    }

    public static function vehicle(Vehicle $vehicle)
    {
        return view('limited.vehicle', [
            'vehicle' => $vehicle,
            'issues' => auth()->user()->level('issues') === Permissions::NONE
                ? null
                : $vehicle->issues()->open()->orderByDesc('event_date')->get(),
        ]);
    }

    public static function issues()
    {
        $issues = Issue::with('vehicle')->forCurrentUser()->open()->orderByDesc('event_date')->get();

        return view('limited.issues', compact('issues'));
    }

    public static function issue(Issue $issue)
    {
        abort_unless(in_array($issue->status, ['open', 'in_progress'], true), 404);

        return view('limited.issue', compact('issue'));
    }

    public static function equipments()
    {
        $equipments = Equipment::with('vehicle', 'equipmentType')->visibleToCurrentUser()->get();

        return view('limited.equipments', compact('equipments'));
    }

    public static function equipment(Equipment $equipment)
    {
        return view('limited.equipment', [
            'equipment' => $equipment->load('vehicle', 'equipmentType'),
            'issues' => $equipment->issues()->open()->orderByDesc('event_date')->get(),
        ]);
    }
}
