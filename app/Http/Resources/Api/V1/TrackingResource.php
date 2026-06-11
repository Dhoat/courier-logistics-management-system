<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // $this->resource is the array returned by TrackingPublicService
        return [
            'awb_number' => $this->resource['awb_number'] ?? null,
            'current_status' => $this->resource['current_status'] ?? null,
            'origin' => $this->resource['origin'] ?? null,
            'destination' => $this->resource['destination'] ?? null,
            'booking_date' => $this->resource['booking_date'] ?? null,
            'expected_delivery' => $this->resource['expected_delivery'] ?? null,
            'timeline' => $this->resource['timeline'] ?? [],
        ];
    }
}
