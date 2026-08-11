<?php

namespace App\Jobs;

use App\Models\AuditLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CreateAuditLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public array $logData;

    public $tries = 3;
    public $timeout = 120;
    
    public function backoff()
    {
        return [10, 30, 60];
    }

    public function __construct(array $logData)
    {
        $this->logData = $logData;
        $this->onQueue('audit');
    }

    public function handle(): void
    {
        try {
            AuditLog::create($this->logData);
        } catch (\Exception $e) {
            Log::error('AuditLog creation failed: ' . $e->getMessage(), [
                'data' => $this->logData,
                'exception' => $e
            ]);
        }
    }
}
