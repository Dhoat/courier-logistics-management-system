<?php

namespace App\Services;

use App\Repositories\Contracts\TrackingHistoryRepositoryInterface;
use App\Repositories\Contracts\ShipmentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use App\Models\TrackingHistory;

class TrackingService
{
    protected TrackingHistoryRepositoryInterface $trackingHistoryRepository;
    protected ShipmentRepositoryInterface $shipmentRepository;

    public function __construct(
        TrackingHistoryRepositoryInterface $trackingHistoryRepository,
        ShipmentRepositoryInterface $shipmentRepository
    ) {
        $this->trackingHistoryRepository = $trackingHistoryRepository;
        $this->shipmentRepository = $shipmentRepository;
    }

    /**
     * Adds a tracking update and syncs the shipment's master status.
     *
     * @param string $shipmentId
     * @param string $statusId
     * @param string|null $location
     * @param string|null $remarks
     * @param string|null $updatedBy
     * @return TrackingHistory
     */
    public function addTrackingUpdate(
        string $shipmentId, 
        string $statusId, 
        ?string $location = null, 
        ?string $remarks = null, 
        ?string $updatedBy = null,
        bool $syncStatus = true
    ): TrackingHistory {
        return DB::transaction(function () use ($shipmentId, $statusId, $location, $remarks, $updatedBy, $syncStatus) {
            
            // Create the history record
            $trackingRecord = $this->trackingHistoryRepository->create([
                'shipment_id' => $shipmentId,
                'status_id' => $statusId,
                'location' => $location,
                'remarks' => $remarks,
                'updated_by' => $updatedBy,
            ]);

            if ($syncStatus) {
                // Sync the shipment master table status
                $this->shipmentRepository->update($shipmentId, ['status_id' => $statusId]);
            }

            return $trackingRecord;
        });
    }

    /**
     * Get full tracking history for a shipment.
     *
     * @param string $shipmentId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getShipmentHistory(string $shipmentId)
    {
        return $this->trackingHistoryRepository->getHistoryByShipmentId($shipmentId);
    }
}
