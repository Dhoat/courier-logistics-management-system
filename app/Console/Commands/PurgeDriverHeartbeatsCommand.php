<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DriverHeartbeat;
use Carbon\Carbon;

class PurgeDriverHeartbeatsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drivers:purge-heartbeats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Purge driver heartbeats older than 90 days to archive, and delete older than 90 days from hot storage.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting purge of old driver heartbeats...');

        $ninetyDaysAgo = Carbon::now()->subDays(90);

        // For this phase, we simply delete from hot storage.
        // In a real enterprise system, we might move to S3/Cold storage first.
        $deleted = DriverHeartbeat::where('captured_at', '<', $ninetyDaysAgo)->delete();

        $this->info("Successfully purged {$deleted} old driver heartbeats from hot storage.");
    }
}
