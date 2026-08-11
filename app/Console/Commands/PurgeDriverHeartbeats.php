<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PurgeDriverHeartbeats extends Command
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
    protected $description = 'Archive 30-day old heartbeats and purge 90-day old archives';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting heartbeat archival process...');

        $thirtyDaysAgo = now()->subDays(30);
        $ninetyDaysAgo = now()->subDays(90);

        // Move 30-day old records to archive
        $oldHeartbeats = \Illuminate\Support\Facades\DB::table('driver_heartbeats')
            ->where('captured_at', '<', $thirtyDaysAgo)
            ->get();

        $archivedCount = 0;
        foreach ($oldHeartbeats->chunk(1000) as $chunk) {
            $dataToArchive = $chunk->map(function ($item) {
                return [
                    'driver_id' => $item->driver_id,
                    'battery_level' => $item->battery_level,
                    'network_type' => $item->network_type,
                    'app_version' => $item->app_version,
                    'device_id' => $item->device_id,
                    'captured_at' => $item->captured_at,
                    'archived_at' => now(),
                    'created_at' => $item->created_at,
                    'updated_at' => current_time_for_db(),
                ];
            })->toArray();

            \Illuminate\Support\Facades\DB::table('driver_heartbeats_archive')->insert($dataToArchive);
            \Illuminate\Support\Facades\DB::table('driver_heartbeats')->whereIn('id', $chunk->pluck('id'))->delete();
            $archivedCount += $chunk->count();
        }

        $this->info("Archived {$archivedCount} heartbeats older than 30 days.");

        // Purge 90-day old archives
        $purgedCount = \Illuminate\Support\Facades\DB::table('driver_heartbeats_archive')
            ->where('captured_at', '<', $ninetyDaysAgo)
            ->delete();

        $this->info("Purged {$purgedCount} archived heartbeats older than 90 days.");
    }

    private function current_time_for_db() {
        return now();
    }
}
