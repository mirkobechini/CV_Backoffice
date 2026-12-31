<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocca pagine, esportazioni e API in base ai permessi del ruolo: nascondere
 * la voce di menu non basta, l'indirizzo resta raggiungibile.
 */
class EnforceAreaPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->activeGroup()) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            $this->api($request);
        } elseif ($request->routeIs('admin.csv-import.*')) {
            $entity = $request->input('entity');
            $areas = ['issues' => ['issues'], 'mileage-logs' => ['fleet']][is_string($entity) ? $entity : ''] ?? ['issues', 'fleet'];
            abort_unless(collect($areas)->contains(fn ($a) => $user->canEdit($a)), 403);
        } elseif ($area = Permissions::routeArea($request)) {
            $level = $user->level($area);
            $ok = match (true) {
                Permissions::needsEdit($request) => $level === Permissions::EDIT,
                $level === Permissions::LIMITED => Permissions::allowsLimited($request),
                default => $level !== Permissions::NONE,
            };
            abort_unless($ok, 403);
        }

        return $next($request);
    }

    private function api(Request $request): void
    {
        $resource = $request->is('api/v1/sync/*') ? $request->segment(4) : $request->segment(2);
        $area = [
            'vehicles' => 'vehicles', 'issues' => 'issues', 'deadlines' => 'deadlines',
            'maintenance-records' => 'appointments', 'equipment' => 'equipment',
        ][$resource] ?? null;

        if (! $area) {
            return;
        }

        // La ricerca veicoli in sidebar restituisce solo sigla e targa: basta la vista ridotta.
        $ok = $request->is('api/vehicles/suggestions')
            ? $request->user()->level($area) !== Permissions::NONE
            : $request->user()->canView($area);

        abort_unless($ok, 403);
    }
}
