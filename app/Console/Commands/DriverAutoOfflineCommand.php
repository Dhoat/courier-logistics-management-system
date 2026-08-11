<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Driver;
use App\Services\DriverStateMachineService;
use Carbon\Carbon;

class DriverAutoOfflineCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drivers:auto-offline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically switch inactive drivers to AUTO_OFFLINE status.';

    /**
     * Execute the console command.
     */
    public function handle(DriverStateMachineService $stateMachine)
    {
        $this->info('Checking for inactive drivers...');

        $inactiveThreshold = config('courier.driver_inactivity_minutes', 60);

        $inactiveDrivers = Driver::where('status', 'ONLINE')
            ->where('last_seen_at', '<', Carbon::now()->subMinutes($inactiveThreshold))
            ->get();

        $count = 0;

        foreach ($inactiveDrivers as $driver) {
            try {
                $stateMachine->transition($driver, 'AUTO_OFFLINE');
                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to auto-offline driver {$driver->id}: " . $e->getMessage());
            }
        }

        $this->info("Successfully auto-offlined {$count} drivers.");
    }
}
