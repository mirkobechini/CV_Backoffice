<?php

namespace App\Services\Sync;

use App\Models\SyncTombstone;
use Illuminate\Support\Carbon;

class SyncService
{
    public function pull(string $r, ?int $groupId, ?string $cursor, int $limit): array
    {
        if (! $groupId) {
            return ['group_id' => null, 'data' => [], 'deleted' => [], 'cursor' => null, 'has_more' => false];
        }

        $c = $cursor === null ? null : $this->decode($cursor, $groupId);
        $c ??= ['u' => null, 'i' => 0, 'd' => $cursor === null ? (int) SyncTombstone::max('id') : 0];

        $q = SyncRegistry::visible($r, $groupId)->with(SyncRegistry::with($r));
        $t = $q->getModel()->getTable();
        $c['u'] && $q->where(fn ($w) => $w->where("$t.updated_at", '>', $c['u'])
            ->orWhere(fn ($x) => $x->where("$t.updated_at", $c['u'])->where("$t.id", '>', $c['i'])));
        $rows = $q->orderBy("$t.updated_at")->orderBy("$t.id")->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);

        if ($last = $rows->last()) {
            $c['u'] = $last->updated_at->format('Y-m-d H:i:s');
            $c['i'] = $last->id;
        }

        [$deleted, $tmore, $c['d']] = $this->tombstones($r, $groupId, $c['d'], $limit, $cursor === null);

        return [
            'group_id' => $groupId,
            'data' => $rows->map(fn ($m) => SyncRegistry::serialize($r, $m))->values()->all(),
            'deleted' => $deleted,
            'cursor' => $this->encode($c, $groupId),
            'has_more' => $more || $tmore,
        ];
    }

    private function tombstones(string $r, int $groupId, int $after, int $limit, bool $first): array
    {
        if ($first) {
            return [[], false, $after];
        }

        $rows = SyncTombstone::where('resource', $r)->where('id', '>', $after)
            ->where(fn ($w) => $w->where('group_id', $groupId)->orWhereNull('group_id'))
            ->orderBy('id')->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);
        $alive = SyncRegistry::visible($r, $groupId)->whereIn((new (SyncRegistry::modelClass($r)))->getQualifiedKeyName(), $rows->pluck('record_id'))
            ->pluck('id')->flip();
        $out = $rows->reject(fn ($t) => $alive->has($t->record_id))
            ->map(fn ($t) => ['id' => $t->record_id, 'deleted_at' => $t->created_at->toIso8601String()])->values()->all();

        return [$out, $more, $rows->last()?->id ?? $after];
    }

    private function encode(array $c, int $groupId): string
    {
        return base64_encode(json_encode($c + ['g' => $groupId, 't' => time()]));
    }

    private function decode(string $s, int $groupId): ?array
    {
        $c = json_decode((string) base64_decode($s, true), true);

        if (! is_array($c) || ! isset($c['g'], $c['t'], $c['i'], $c['d']) || $c['g'] !== $groupId
            || Carbon::createFromTimestamp($c['t'])->lt(now()->subDays(config('sync.tombstone_days')))) {
            throw new CursorExpired;
        }

        return ['u' => $c['u'] ?? null, 'i' => (int) $c['i'], 'd' => (int) $c['d']];
    }
}
