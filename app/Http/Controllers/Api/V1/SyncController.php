<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Sync\CursorExpired;
use App\Services\Sync\SyncRegistry;
use App\Services\Sync\SyncService;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function show(Request $request, SyncService $sync, string $resource)
    {
        abort_unless(SyncRegistry::has($resource), 404);

        $request->validate(['since' => 'nullable|string|max:500', 'limit' => 'nullable|integer|min:1']);
        $limit = max(1, min((int) ($request->limit ?: config('sync.default_limit')), config('sync.max_limit')));

        try {
            return response()->json($sync->pull($resource, $request->user()->activeGroup()?->id, $request->since, $limit));
        } catch (CursorExpired) {
            return response()->json(['message' => 'Cursore non valido o scaduto: ripeti la sincronizzazione completa.', 'resync' => true], 410);
        }
    }
}
