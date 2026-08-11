<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SimulateHighLoad extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'simulation:high-load {count=10000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulate high load for testing Horizon queue scaling';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');
        $this->info("Dispatching {$count} heartbeat jobs...");

        $bar = $this->output->createProgressBar($count);

        for ($i = 0; $i < $count; $i++) {
            $data = [
                'driver_id' => \Illuminate\Support\Str::uuid()->toString(),
                'battery_level' => rand(10, 100),
                'network_type' => '4G',
                'app_version' => '2.1.0',
                'device_id' => 'sim_device_' . $i,
                'captured_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            \App\Jobs\DriverHeartbeatJob::dispatch($data);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('High load simulation dispatched successfully.');
    }
}
