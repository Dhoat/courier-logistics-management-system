<?php

namespace App\Services;

use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    protected ShipmentRepositoryInterface $shipmentRepository;
    protected AWBService $awbService;
    protected TrackingService $trackingService;

    public function __construct(
        ShipmentRepositoryInterface $shipmentRepository,
        AWBService $awbService,
        TrackingService $trackingService
    ) {
        $this->shipmentRepository = $shipmentRepository;
        $this->awbService = $awbService;
        $this->trackingService = $trackingService;
    }

    /**
     * Creates a new shipment, coordinates AWB generation, and creates the initial tracking record.
     *
     * @param array $data
     * @param string $initialStatusId
     * @param string|null $creatorId
     * @return Shipment
     */
    public function createShipment(array $data, ?string $creatorId = null): Shipment
    {
        return DB::transaction(function () use ($data, $creatorId) {
            
            $initialStatusId = \App\Models\LkpStatus::firstOrCreate(
                ['code' => \App\Enums\ShipmentStatus::BOOKED->value],
                ['name' => 'Booked', 'description' => 'Shipment booked', 'type' => 'GENERAL']
            )->id;
            
            // Hybrid Booking Validation & Backward Compatibility
            if (isset($data['sender_id']) && !empty($data['sender_id'])) {
                $data['sender_type'] = \App\Enums\SenderType::REGISTERED->value;
            } elseif (isset($data['sender_name_snapshot']) && !empty($data['sender_name_snapshot'])) {
                $data['sender_type'] = \App\Enums\SenderType::WALK_IN->value;
            }

            $senderType = $data['sender_type'] ?? \App\Enums\SenderType::REGISTERED->value;

            $data['booking_source'] = $data['booking_source'] ?? \App\Enums\BookingSource::ADMIN_PANEL->value;

            if ($senderType === \App\Enums\SenderType::REGISTERED->value) {
                if (empty($data['sender_id'])) {
                    throw new \Exception('sender_id is mandatory for REGISTERED shipments.');
                }
            } elseif ($senderType === \App\Enums\SenderType::WALK_IN->value) {
                if (!empty($data['sender_id'])) {
                    throw new \Exception('sender_id must be null for WALK_IN shipments.');
                }
                if (empty($data['sender_name_snapshot']) || empty($data['sender_phone_snapshot'])) {
                    throw new \Exception('sender_name_snapshot and sender_phone_snapshot are mandatory for WALK_IN shipments.');
                }
            } else {
                throw new \Exception('Invalid sender_type provided.');
            }

            // Resolve Hubs from Branches
            if (isset($data['origin_branch_id'])) {
                $originBranch = \App\Models\Branch::with('city.hubs')->find($data['origin_branch_id']);
                $originHub = $originBranch?->city?->hubs?->first();
                
                if (!$originHub) {
                    throw new \Exception("Origin branch does not have an assigned hub in its city.");
                }
                $data['origin_hub_id'] = $originHub->id;
            }

            if (isset($data['destination_branch_id'])) {
                $destinationBranch = \App\Models\Branch::with('city.hubs')->find($data['destination_branch_id']);
                $destinationHub = $destinationBranch?->city?->hubs?->first();
                
                if (!$destinationHub) {
                    throw new \Exception("Destination branch does not have an assigned hub in its city.");
                }
                $data['destination_hub_id'] = $destinationHub->id;
            }

            // Weight Unit Conversion
            $weightUnit = $data['weight_unit'] ?? \App\Enums\WeightUnit::KG->value;
            $weight = (float) ($data['weight'] ?? 0);
            
            if ($weightUnit === \App\Enums\WeightUnit::GRAM->value) {
                $normalizedWeight = $weight / 1000;
                $data['weight_unit'] = \App\Enums\WeightUnit::GRAM->value;
            } else {
                $normalizedWeight = $weight;
                $data['weight_unit'] = \App\Enums\WeightUnit::KG->value;
            }
            
            $normalizedWeight = round($normalizedWeight, 3);

            if ($normalizedWeight <= 0) {
                throw new \Exception('Weight must be greater than 0.');
            }
            
            $data['weight'] = $normalizedWeight;

            // Generate a unique AWB securely using NumberSequences locking
            $awbNumber = $this->awbService->generateAwbNumber();
            
            $data['awb_number'] = $awbNumber;
            $data['status_id'] = $initialStatusId;
            $data['shipment_date'] = $data['shipment_date'] ?? now()->toDateString();

            // Save the shipment
            $shipment = $this->shipmentRepository->create($data);

            // Coordinate Tracking Service to add initial update (Origin)
            $this->trackingService->addTrackingUpdate(
                $shipment->id,
                $initialStatusId,
                'Origin',
                'Shipment created',
                $creatorId
            );

            // Fire ShipmentCreated event
            event(new \App\Events\ShipmentCreated($shipment));

            return $shipment;
        });
    }

    /**
     * Get a shipment's full details by AWB.
     *
     * @param string $awb
     * @return Shipment|null
     */
    public function getShipmentDetails(string $awb): ?Shipment
    {
        return $this->shipmentRepository->findByAwb($awb);
    }
}
