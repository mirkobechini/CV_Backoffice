<?php

namespace App\Console\Commands;

use App\Models\SyncTombstone;
use Illuminate\Console\Command;

class PruneSyncTombstones extends Command
{
    protected $signature = 'sync:prune-tombstones';

    protected $description = 'Elimina le cancellazioni di sync più vecchie della soglia di conservazione';

    public function handle(): int
    {
        $n = SyncTombstone::where('created_at', '<', now()->subDays(config('sync.tombstone_days')))->delete();
        $this->info("Eliminati $n tombstone.");

        return self::SUCCESS;
    }
}
