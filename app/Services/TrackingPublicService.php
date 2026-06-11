<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingHistory;
use Carbon\Carbon;

class TrackingPublicService
{
    /**
     * Retrieve public tracking information for an AWB safely.
     */
    public function trackShipment(string $awbNumber): ?array
    {
        // Optimized using left joins to fetch branch city details in a single query
        $shipment = Shipment::select([
                'shipments.*',
                'statuses.name as current_status_name',
                'origin_cities.name as origin_city_name',
                'destination_cities.name as destination_city_name'
            ])
            ->leftJoin('lkp_statuses as statuses', 'shipments.status_id', '=', 'statuses.id')
            ->leftJoin('branches as origin_branches', 'shipments.origin_branch_id', '=', 'origin_branches.id')
            ->leftJoin('cities as origin_cities', 'origin_branches.city_id', '=', 'origin_cities.id')
            ->leftJoin('branches as destination_branches', 'shipments.destination_branch_id', '=', 'destination_branches.id')
            ->leftJoin('cities as destination_cities', 'destination_branches.city_id', '=', 'destination_cities.id')
            ->where('awb_number', $awbNumber)
            ->first();

        if (!$shipment) {
            return null;
        }

        // Fetch tracking timeline history separately with status relationship
        $trackingHistories = TrackingHistory::with('status')
            ->where('shipment_id', $shipment->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Format timeline safely
        $timeline = $trackingHistories->map(function ($history) {
            return [
                'status' => $history->status->name ?? 'Unknown',
                'location' => $history->location,
                'remarks' => $history->remarks,
                'date' => $history->created_at->format('d M Y, h:i A'),
            ];
        })->values()->toArray();

        // Calculate expected delivery safely (assuming 3 days from shipment date for demo)
        $expectedDelivery = $shipment->shipment_date ? Carbon::parse($shipment->shipment_date)->addDays(3)->format('d M Y') : 'TBD';

        return [
            'awb_number' => $shipment->awb_number,
            'current_status' => $shipment->current_status_name ?? 'Unknown',
            'origin' => $shipment->origin_city_name ?? 'Unknown',
            'destination' => $shipment->destination_city_name ?? 'Unknown',
            'booking_date' => $shipment->shipment_date ? Carbon::parse($shipment->shipment_date)->format('d M Y') : 'Unknown',
            'expected_delivery' => $expectedDelivery,
            'timeline' => $timeline,
        ];
    }
}
