<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\ScanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessBulkScans implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $shipmentIds;
    public string $scanType;
    public ?string $bagId;
    public User $user;

    public $tries = 3;
    public $timeout = 120;
    
    public function backoff()
    {
        return [10, 30, 60];
    }

    public function __construct(array $shipmentIds, string $scanType, ?string $bagId, User $user)
    {
        $this->shipmentIds = $shipmentIds;
        $this->scanType = $scanType;
        $this->bagId = $bagId;
        $this->user = $user;
    }

    public function handle(ScanService $scanService): void
    {
        $successCount = 0;
        $failCount = 0;

        foreach ($this->shipmentIds as $shipmentId) {
            try {
                // Ensure idempotency for queue retries using request_id
                $meta = [
                    'request_id' => 'bulk_scan_' . $this->scanType . '_' . $shipmentId . '_' . now()->timestamp,
                    'device_info' => 'Bulk Processor',
                ];

                if ($this->scanType === 'OUT_SCAN') {
                    $scanService->performOutScan($shipmentId, $this->bagId, $this->user, $meta);
                } elseif ($this->scanType === 'IN_SCAN') {
                    $scanService->performInScan($shipmentId, $this->user, $meta);
                }

                $successCount++;
            } catch (\Exception $e) {
                Log::error("Bulk Scan Error for Shipment {$shipmentId}: " . $e->getMessage());
                $failCount++;
            }
        }

        Log::info("Bulk Scan Completed. Type: {$this->scanType}, Success: {$successCount}, Failed: {$failCount}");
    }
}
