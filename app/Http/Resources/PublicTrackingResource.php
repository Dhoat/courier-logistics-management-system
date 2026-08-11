<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicTrackingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'awb_number' => $this->awb_number,
            'status' => $this->status ? $this->status->code : null, // Assuming status is a relation
            'status_name' => $this->status ? $this->status->name : null,
            'tracking_timeline' => $this->trackingHistories->map(function ($history) {
                return [
                    'status_code' => $history->status_code,
                    'status_name' => $history->status_name,
                    'location' => $history->location,
                    'remarks' => $history->public_remarks, // Only expose safe public remarks
                    'created_at' => $history->created_at->toIso8601String(),
                ];
            }),
            'eta' => $this->eta ? $this->eta->toIso8601String() : null, // Assuming ETA exists on shipment or calculate it
        ];
    }
}
