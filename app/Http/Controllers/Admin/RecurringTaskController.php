<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\RecurringTaskCheck;
use App\Models\RecurringTaskSetting;
use App\Services\RecurringTaskService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringTaskController extends Controller
{
    public function __construct(private readonly RecurringTaskService $tasks) {}

    public function index()
    {
        return view('admin.recurring-tasks.index', ['settings' => $this->tasks->settings($this->group())]);
    }

    public function update(Request $request)
    {
        $group = $this->group();
        $data = $request->validate([
            'tasks' => 'required|array',
            'tasks.*.enabled' => 'boolean',
            'tasks.*.period' => ['required', Rule::in(array_keys(RecurringTaskService::periods()))],
            'tasks.*.due_days' => 'nullable|integer|min:1|max:366',
        ], ['tasks.*.due_days.*' => 'La scadenza deve essere un numero di giorni tra 1 e 366.']);

        foreach (array_intersect_key($data['tasks'], RecurringTaskService::definitions()) as $key => $row) {
            RecurringTaskSetting::updateOrCreate(
                ['group_id' => $group->id, 'task_key' => $key],
                ['enabled' => (bool) ($row['enabled'] ?? false), 'period' => $row['period'], 'due_days' => $row['due_days'] ?? null],
            );
        }

        return redirect()->route('admin.recurring-tasks.index')->with('status', 'Attività periodiche aggiornate.');
    }

    public function show(string $task)
    {
        $setting = $this->manual($task);
        [$from] = $this->tasks->range($setting->period);
        $checks = RecurringTaskCheck::with('user')
            ->where('group_id', $setting->group_id)
            ->where('task_key', $task)
            ->whereDate('period_start', $from)
            ->get()
            ->keyBy('vehicle_id');

        return view('admin.recurring-tasks.show', [
            'status' => $this->tasks->status($setting),
            'vehicles' => $this->tasks->vehicles($setting),
            'checks' => $checks,
        ]);
    }

    public function check(Request $request, string $task)
    {
        $setting = $this->manual($task);
        [$from] = $this->tasks->range($setting->period);
        $data = $request->validate(['vehicles' => 'array', 'vehicles.*' => 'integer']);
        $ids = $this->tasks->vehicles($setting)->pluck('id')->intersect($data['vehicles'] ?? []);
        $key = ['group_id' => $setting->group_id, 'task_key' => $task];

        RecurringTaskCheck::where($key)->whereDate('period_start', $from)->whereNotIn('vehicle_id', $ids)->delete();
        $existing = RecurringTaskCheck::where($key)->whereDate('period_start', $from)->pluck('vehicle_id');
        foreach ($ids->diff($existing) as $id) {
            RecurringTaskCheck::create($key + ['vehicle_id' => $id, 'period_start' => $from, 'user_id' => $request->user()->id]);
        }

        return redirect()->route('admin.recurring-tasks.show', $task)->with('status', 'Controlli salvati.');
    }

    private function group(): Group
    {
        abort_unless(auth()->user()->canView('tasks'), 403);

        return auth()->user()->activeGroup() ?? abort(403);
    }

    private function manual(string $task): RecurringTaskSetting
    {
        $group = $this->group();
        abort_unless(RecurringTaskService::definitions()[$task]['manual'] ?? false, 404);
        $setting = $this->tasks->settings($group)[$task];
        abort_unless($setting->enabled, 404);

        return $setting;
    }
}
