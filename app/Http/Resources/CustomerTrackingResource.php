<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerTrackingResource extends JsonResource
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
            'status' => $this->status ? $this->status->code : null,
            'status_name' => $this->status ? $this->status->name : null,
            'tracking_timeline' => $this->trackingHistories->map(function ($history) {
                return [
                    'status_code' => $history->status_code,
                    'status_name' => $history->status_name,
                    'location' => $history->location,
                    'remarks' => $history->remarks, 
                    'created_at' => $history->created_at->toIso8601String(),
                ];
            }),
            'eta' => $this->eta ? $this->eta->toIso8601String() : null,
            
            // Exposed PII/Internal links exclusively for authenticated customers
            'pod_url' => $this->pod_url,
            'invoice_url' => $this->invoice_url,
            'sender_name' => $this->sender_name,
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'receiver_address' => $this->receiver_address,
        ];
    }
}
