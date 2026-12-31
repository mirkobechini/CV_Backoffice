<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\RolePermission;
use App\Support\Permissions;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    private const ROLES = [Group::ROLE_SOTTOCAPO, Group::ROLE_MEMBER];

    public function index()
    {
        $group = $this->group();
        $saved = RolePermission::where('group_id', $group->id)->get()->keyBy(fn ($p) => "{$p->role}.{$p->area}");
        $matrix = [];
        foreach (self::ROLES as $role) {
            foreach (array_keys(Permissions::areas()) as $area) {
                $matrix[$role][$area] = $saved->get("$role.$area")?->level ?? Permissions::default($role, $area);
            }
        }

        return view('admin.permissions.index', ['matrix' => $matrix, 'group' => $group]);
    }

    public function update(Request $request)
    {
        $group = $this->group();
        $data = $request->validate(['levels' => 'required|array']);

        foreach (self::ROLES as $role) {
            foreach (array_keys(Permissions::areas()) as $area) {
                $level = $data['levels'][$role][$area] ?? null;
                if (is_string($level) && isset(Permissions::levels($area)[$level])) {
                    RolePermission::updateOrCreate(
                        ['group_id' => $group->id, 'role' => $role, 'area' => $area],
                        ['level' => $level],
                    );
                }
            }
        }

        return redirect()->route('admin.permissions.index')->with('status', 'Permessi aggiornati.');
    }

    private function group(): Group
    {
        abort_unless(auth()->user()->isCapo(), 403);

        return auth()->user()->activeGroup();
    }
}
