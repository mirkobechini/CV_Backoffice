<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\DetectsDuplicates;
use App\Http\Controllers\Concerns\SortableAndGroupable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIssueRequest;
use App\Http\Requests\UpdateIssueRequest;
use App\Models\Issue;
use App\Models\IssueSparePart;
use App\Models\Tire;
use App\Models\Vehicle;
use App\Support\LimitedViews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

class IssueController extends Controller
{
    use DetectsDuplicates;
    use SortableAndGroupable;

    public function __construct()
    {
        $this->authorizeResource(Issue::class, 'issue');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->user()->isLimited('issues')) {
            return LimitedViews::issues();
        }

        $validated = $request->validate([
            'group_by' => 'nullable|in:vehicle,status,date,part',
            'sort_by' => 'nullable|in:vehicle,status,date,part',
            'sort_dir' => 'nullable|in:asc,desc',
            'status_filter' => 'nullable|in:all,active,open,in_progress,closed',
            'view' => 'nullable|in:table,card',
        ]);

        $view = $validated['view'] ?? 'table';
        // La vista a card è sempre raggruppata per veicolo (voce roadmap
        // 7b): non è un raggruppamento scelto dall'utente come per la
        // tabella, quindi ignora group_by in quel caso.
        $groupBy = $view === 'card' ? 'vehicle' : ($validated['group_by'] ?? null);
        $sortBy = $validated['sort_by'] ?? 'date';
        $sortDir = $validated['sort_dir'] ?? ($validated['sort_by'] ?? null ? 'asc' : 'desc');
        // Di default la vista a card mostra solo i guasti non chiusi
        // (roadmap 7b); la tabella resta "Tutti" come sempre, a meno che
        // l'utente non abbia scelto esplicitamente un filtro diverso.
        $statusFilter = $validated['status_filter'] ?? ($view === 'card' ? 'active' : 'all');

        $search = $request->get('q');

        $issuesQuery = Issue::with('vehicle.brand', 'vehicle.carModel', 'spareParts')
            ->forCurrentUser();

        // Issue::$searchable copre solo description/status: il campo cerca
        // "veicolo o descrizione" (vedi placeholder in vista), quindi il
        // veicolo va cercato esplicitamente sulla relazione, non tramite lo
        // scope search() generico che non risale mai al veicolo.
        if ($search) {
            $issuesQuery->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vq) use ($search) {
                        $vq->where('internal_code', 'like', "%{$search}%")
                            ->orWhere('license_plate', 'like', "%{$search}%");
                    });
            });
        }

        if ($statusFilter === 'active') {
            $issuesQuery->whereIn('status', ['open', 'in_progress']);
        } elseif ($statusFilter !== 'all') {
            $issuesQuery->where('status', $statusFilter);
        }

        $issues = $this->applySorting(
            $issuesQuery,
            $sortBy,
            $sortDir,
            [
                'vehicle' => fn (Issue $i) => $i->vehicle?->internal_code ?? '',
                'status' => 'status',
                'date' => 'event_date',
                'part' => 'part',
            ]
        );

        $groupedIssues = $this->applyGrouping($issues, $groupBy, function (Issue $issue) use ($groupBy) {
            return match ($groupBy) {
                'vehicle' => $issue->vehicle?->internal_code ?? 'N/A',
                'status' => match ($issue->status) {
                    'open' => 'Aperto',
                    'in_progress' => 'In lavorazione',
                    'closed' => 'Risolto',
                    default => 'Sconosciuto',
                },
                'date' => $issue->event_date
                    ? ucfirst($issue->event_date->locale('it')->translatedFormat('F Y'))
                    : 'N/A',
                'part' => $issue->part ?? 'N/A',
            };
        });

        $issuesWithoutPartCount = Issue::forCurrentUser()
            ->whereNull('part')
            ->count();

        return view('admin.issues.index', compact('issues', 'groupBy', 'sortBy', 'sortDir', 'groupedIssues', 'statusFilter', 'issuesWithoutPartCount', 'view') + [
            'groupToggleUrl' => fn ($f) => $this->groupToggleUrl($f, $groupBy, 'admin.issues.index'),
            'sortToggleUrl' => fn ($f) => $this->sortToggleUrl($f, $sortBy, $sortDir, 'admin.issues.index'),
            'sortIcon' => fn ($f) => $this->sortIcon($f, $sortBy, $sortDir),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $vehicles = Vehicle::forCurrentUser()->get();
        // Preselezione veicolo quando si arriva dalla create appuntamento.
        $selectedVehicleId = request('vehicle_id');
        $tires = Tire::forCurrentUser()->with('vehicle')->get();

        // Guasti ancora aperti/in lavorazione di tutti i veicoli del gruppo,
        // mostrati filtrati per veicolo selezionato (stesso pattern delle
        // gomme sopra): chi segnala un nuovo guasto vede prima se qualcun
        // altro ha già segnalato lo stesso problema su quel veicolo, invece
        // di scoprirlo solo dopo un controllo duplicati che intercetta solo
        // un doppio submit identico entro 5 minuti.
        $openIssues = Issue::whereIn('status', ['open', 'in_progress'])
            ->forCurrentUser()
            ->orderByDesc('event_date')
            ->get();

        return view('admin.issues.create', compact('vehicles', 'selectedVehicleId', 'tires', 'openIssues'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreIssueRequest $request)
    {
        $data = $request->validated();

        $duplicateIssue = $this->findDuplicate(Issue::class, [
            'vehicle_id' => $data['vehicle_id'],
            'description' => $data['description'],
            'event_date' => $data['event_date'],
            'status' => $data['status'],
        ]);

        if ($duplicateIssue) {
            return redirect()
                ->route('admin.issues.show', $duplicateIssue->id)
                ->with('status', 'Guasto già registrato: creazione duplicata bloccata.');
        }

        $issueData = $this->buildIssueData($data, $request);

        $newIssue = Issue::create($issueData);
        $newIssue->tires()->sync($data['tire_ids'] ?? []);

        return redirect()->route('admin.issues.show', $newIssue->id)->with('status', 'Guasto aggiunto con successo.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Issue $issue)
    {
        if (auth()->user()->isLimited('issues')) {
            return LimitedViews::issue($issue);
        }

        $activities = $issue->activities()->with('causer')->latest()->get();

        // Lo storico "ordinato"/"arrivato" vive nell'activity log dei pezzi
        // (IssueSparePart), non in quello del guasto: va unito a parte
        // nella vista invece di risalire da $activities.
        $sparePartActivities = Activity::where('subject_type', IssueSparePart::class)
            ->whereIn('subject_id', $issue->spareParts->pluck('id'))
            ->latest()
            ->get();

        return view('admin.issues.show', compact('issue', 'activities', 'sparePartActivities'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Issue $issue)
    {
        $vehicles = Vehicle::forCurrentUser()->get();
        $tires = Tire::forCurrentUser()->with('vehicle')->get();

        return view('admin.issues.edit', compact('issue', 'vehicles', 'tires'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateIssueRequest $request, Issue $issue)
    {
        $data = $request->validated();
        $issueData = $this->buildIssueData($data, $request, $issue);
        $issue->update($issueData);
        $issue->tires()->sync($data['tire_ids'] ?? []);

        return redirect()->route('admin.issues.show', $issue->id)->with('status', 'Guasto aggiornato con successo.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Issue $issue)
    {
        $this->authorize('delete', $issue);
        $issue->delete();

        return redirect()->route('admin.issues.index')->with('status', 'Guasto eliminato con successo.');
    }

    /**
     * Costruisce l'array dati per creazione/aggiornamento, gestendo l'upload dell'immagine.
     */
    private function buildIssueData(array $data, $request, ?Issue $issue = null): array
    {
        $issueData = [
            'vehicle_id' => $data['vehicle_id'],
            'part' => $data['part'],
            'description' => $data['description'],
            'notes' => $data['notes'] ?? null,
            'event_date' => $data['event_date'],
            'status' => $data['status'],
        ];

        if ($request->hasFile('image')) {
            // Elimina l'immagine precedente per evitare leak di storage
            if ($issue && $issue->photo) {
                Storage::disk(config('filesystems.uploads_disk'))->delete($issue->photo);
            }

            $path = $request->file('image')->store('issue_images', config('filesystems.uploads_disk'));
            $issueData['photo'] = $path;
        }

        return $issueData;
    }
}
