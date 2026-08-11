<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DriverHeartbeatJob implements ShouldQueue
{
    use Queueable;

    public array $data;

    public $tries = 1;
    public $timeout = 60;
    
    public function __construct(array $data)
    {
        $this->data = $data;
        $this->onQueue('heartbeat');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        \Illuminate\Support\Facades\DB::table('driver_heartbeats')->insert($this->data);
    }
}
