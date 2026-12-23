<?php

namespace App\Models\Concerns;

use App\Models\SyncTombstone;
use App\Models\Vehicle;
use App\Services\Sync\SyncRegistry;

trait RecordsSyncTombstones
{
    public static function bootRecordsSyncTombstones(): void
    {
        static::deleted(fn ($m) => $m->tombstone($m->syncGroupId($m->getAttributes())));

        static::updated(function ($m) {
            $old = $m->syncGroupId($m->getRawOriginal());

            if ($old !== null && $old !== $m->syncGroupId($m->getAttributes())) {
                $m->tombstone($old);
            }
        });
    }

    abstract public function syncResource(): string;

    public function syncGroupId(array $attrs): ?int
    {
        $vid = $attrs['vehicle_id'] ?? null;

        return $vid ? Vehicle::withTrashed()->whereKey($vid)->value('group_id') : null;
    }

    public function tombstone(?int $groupId): void
    {
        SyncTombstone::create(['resource' => $this->syncResource(), 'record_id' => $this->getKey(), 'group_id' => $groupId]);

        $this instanceof Vehicle && $this->tombstoneChildren($groupId);
    }

    private function tombstoneChildren(?int $groupId): void
    {
        foreach (array_diff(SyncRegistry::names(), ['vehicles']) as $r) {
            SyncRegistry::modelClass($r)::where('vehicle_id', $this->getKey())->pluck('id')
                ->each(fn ($id) => SyncTombstone::create(['resource' => $r, 'record_id' => $id, 'group_id' => $groupId]));
        }
    }
}
