<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneAnonymousSessions extends Command
{
    protected $signature = 'sessions:prune-anonymous';

    protected $description = 'Delete expired anonymous database sessions.';

    public function handle(): int
    {
        if (config('session.driver') !== 'database') {
            $this->error('Anonymous session cleanup requires the database session driver.');

            return self::FAILURE;
        }

        $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
        $deleted = DB::table(config('session.table', 'sessions'))
            ->whereNull('user_id')
            ->where('last_activity', '<', $cutoff)
            ->delete();

        $this->info("Deleted {$deleted} expired anonymous session(s).");

        return self::SUCCESS;
    }
}
