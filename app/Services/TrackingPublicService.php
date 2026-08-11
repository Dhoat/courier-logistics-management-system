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
                'status' => $history->status->code ?? 'Unknown',
                'description' => $history->remarks,
                'timestamp' => $history->created_at->format('Y-m-d\TH:i:s\Z'),
                'location' => $history->location ?? 'Unknown',
            ];
        })->values()->toArray();

        // Check for Return Journey
        $returnJourney = null;
        $cancelledStatusId = \App\Models\LkpStatus::where('code', 'RTO_CANCELLED')->value('id');
        $rtoChild = Shipment::where('parent_shipment_id', $shipment->id)
            ->when($cancelledStatusId, function ($query) use ($cancelledStatusId) {
                return $query->where('status_id', '!=', $cancelledStatusId);
            })
            ->latest()
            ->first();

        if ($rtoChild) {
            $rtoHistories = TrackingHistory::with('status')
                ->where('shipment_id', $rtoChild->id)
                ->orderBy('created_at', 'asc')
                ->get();

            $rtoTimeline = $rtoHistories->map(function ($history) {
                return [
                    'status' => $history->status->code ?? 'Unknown',
                    'description' => $history->remarks,
                    'timestamp' => $history->created_at->format('Y-m-d\TH:i:s\Z'),
                    'location' => $history->location ?? 'Unknown',
                ];
            })->values()->toArray();

            $returnJourney = [
                'rto_awb_number' => $rtoChild->awb_number,
                'history' => $rtoTimeline,
            ];
        }

        // Calculate expected delivery safely (assuming 3 days from shipment date for demo)
        $expectedDelivery = $shipment->shipment_date ? Carbon::parse($shipment->shipment_date)->addDays(3)->format('Y-m-d') : 'TBD';

        $data = [
            'awb_number' => $shipment->awb_number,
            'status' => $shipment->current_status_name ?? 'Unknown',
            'origin' => $shipment->origin_city_name ?? 'Unknown',
            'destination' => $shipment->destination_city_name ?? 'Unknown',
            'booking_date' => $shipment->shipment_date ? Carbon::parse($shipment->shipment_date)->format('Y-m-d') : 'Unknown',
            'expected_delivery' => $expectedDelivery,
            'forward_journey' => $timeline,
        ];

        if ($returnJourney) {
            $data['return_journey'] = $returnJourney;
        }

        return collect($data)->toArray();

    }
}
