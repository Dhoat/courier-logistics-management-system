<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TrackingPublicService;
use App\Models\Shipment;
use Illuminate\Support\Facades\Cache;
use App\Http\Resources\Api\V1\TrackingResource;
use App\Traits\ApiResponse;

class PublicTrackingApiController extends Controller
{
    use ApiResponse;

    /**
     * Retrieve public tracking info with cache hardening for final/immutable shipment states.
     */
    public function track(string $awb, TrackingPublicService $service)
    {
        $cacheKey = "tracking:{$awb}";

        // Retrieve from Cache if present
        $cachedData = Cache::get($cacheKey);
        if ($cachedData) {
            return $this->success(new TrackingResource($cachedData), 'Tracking data retrieved successfully.');
        }

        // Call underlying TrackingPublicService
        $trackingData = $service->trackShipment($awb);

        if (!$trackingData) {
            return $this->error('Shipment not found or tracking is unavailable for this AWB.', 404);
        }

        // Determine if the status is final (DELIVERED, RTO_DELIVERED, or RTO_DELIVERED_TO_SENDER)
        $statusId = Shipment::where('awb_number', $awb)->value('status_id');
        $statusCode = null;
        if ($statusId) {
            $statusCode = \App\Models\LkpStatus::where('id', $statusId)->value('code');
        }

        if (in_array($statusCode, ['DELIVERED', 'RTO_DELIVERED', 'RTO_DELIVERED_TO_SENDER'])) {
            // Cache for 24 hours (86400 seconds)
            Cache::put($cacheKey, $trackingData, 86400);
        }

        return $this->success(new TrackingResource($trackingData), 'Tracking data retrieved successfully.');
    }
}
