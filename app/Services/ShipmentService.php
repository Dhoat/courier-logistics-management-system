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
    public function createShipment(array $data, string $initialStatusId, ?string $creatorId = null): Shipment
    {
        return DB::transaction(function () use ($data, $initialStatusId, $creatorId) {
            
            // Generate a unique AWB securely using NumberSequences locking
            $awbNumber = $this->awbService->generateAwbNumber();
            
            $data['awb_number'] = $awbNumber;
            $data['status_id'] = $initialStatusId;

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
