<?php

namespace App\Services;

use App\Models\Shipment;

class TrackingPublicService
{
    /**
     * Retrieve public tracking information for an AWB safely.
     */
    public function trackShipment(string $awbNumber): ?array
    {
        $shipment = Shipment::with([
            'status', 
            'originBranch.city', 
            'destinationBranch.city',
            'trackingHistories.status'
        ])->where('awb_number', $awbNumber)->first();

        if (!$shipment) {
            return null;
        }

        // Format timeline safely
        $timeline = $shipment->trackingHistories->map(function ($history) {
            return [
                'status' => $history->status->name ?? 'Unknown',
                'location' => $history->location,
                'remarks' => $history->remarks,
                'date' => $history->created_at->format('d M Y, h:i A'),
            ];
        })->sortByDesc('date')->values()->toArray();

        // Calculate expected delivery safely (assuming 3 days from shipment date for demo)
        $expectedDelivery = $shipment->shipment_date ? \Carbon\Carbon::parse($shipment->shipment_date)->addDays(3)->format('d M Y') : 'TBD';

        return [
            'awb_number' => $shipment->awb_number,
            'current_status' => $shipment->status->name ?? 'Unknown',
            'origin' => $shipment->originBranch->city->name ?? 'Unknown',
            'destination' => $shipment->destinationBranch->city->name ?? 'Unknown',
            'booking_date' => $shipment->shipment_date ? \Carbon\Carbon::parse($shipment->shipment_date)->format('d M Y') : 'Unknown',
            'expected_delivery' => $expectedDelivery,
            'timeline' => $timeline,
        ];
    }
}
