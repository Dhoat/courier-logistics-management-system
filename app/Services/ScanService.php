<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\Bag;
use App\Models\ShipmentScan;
use App\Models\User;
use App\Models\LkpStatus;
use Illuminate\Support\Facades\DB;
use Exception;

class ScanService
{
    protected AuditService $auditService;
    protected TrackingService $trackingService;

    public function __construct(?AuditService $auditService = null, ?TrackingService $trackingService = null)
    {
        $this->auditService = $auditService ?? app(AuditService::class);
        $this->trackingService = $trackingService ?? app(TrackingService::class);
    }

    public function performOutScan(string $shipmentId, string $bagId, User $user, array $meta = []): array
    {
        return DB::transaction(function () use ($shipmentId, $bagId, $user, $meta) {
            $bag = Bag::lockForUpdate()->findOrFail($bagId);
            $shipment = Shipment::withTrashed()->lockForUpdate()->findOrFail($shipmentId);

            $requestId = $meta['request_id'] ?? null;
            if ($requestId && ShipmentScan::where('request_id', $requestId)->exists()) {
                return ['status' => 'success', 'message' => 'Duplicate request ignored.'];
            }

            $this->validateOutScan($shipment, $bag, $user);

            // Verify Shipment belongs to Bag
            if (!$shipment->bagShipments()->where('bag_id', $bag->id)->exists()) {
                throw new Exception("Shipment does not belong to the specified Bag.");
            }

            $scan = ShipmentScan::create([
                'shipment_id' => $shipment->id,
                'bag_id' => $bag->id,
                'scan_type' => 'OUT_SCAN',
                'scanned_by' => $user->id,
                'location_type' => $this->getUserLocationType($user),
                'location_id' => $this->getUserLocationId($user),
                'remarks' => $meta['remarks'] ?? null,
                'scanned_at' => now(),
                'device_info' => $meta['device_info'] ?? null,
                'request_id' => $requestId,
            ]);

            $statusInTransit = LkpStatus::where('code', 'IN_TRANSIT')->where('type', 'SHIPMENT_STATUS')->firstOrFail();
            $shipment->status_id = $statusInTransit->id;
            $shipment->save();

            $locationName = $this->getLocationName($scan->location_type, $scan->location_id);
            $this->trackingService->addTrackingUpdate($shipment->id, $statusInTransit->id, $locationName, "Shipment departed from {$locationName}", $user->id, false);
            
            $this->auditService->log('SCAN_ENGINE', 'OUT_SCAN', \App\Models\Shipment::class, $shipment->id, [], ['status' => 'IN_TRANSIT'], 'Out scan performed');

            return ['status' => 'success', 'scan' => $scan];
        });
    }

    public function performInScan(string $shipmentId, User $user, array $meta = []): array
    {
        return DB::transaction(function () use ($shipmentId, $user, $meta) {
            $shipment = Shipment::withTrashed()->lockForUpdate()->findOrFail($shipmentId);

            $requestId = $meta['request_id'] ?? null;
            if ($requestId && ShipmentScan::where('request_id', $requestId)->exists()) {
                return ['status' => 'success', 'message' => 'Duplicate request ignored.'];
            }

            $this->validateInScan($shipment, $user);

            $scan = ShipmentScan::create([
                'shipment_id' => $shipment->id,
                'scan_type' => 'IN_SCAN',
                'scanned_by' => $user->id,
                'location_type' => $this->getUserLocationType($user),
                'location_id' => $this->getUserLocationId($user),
                'remarks' => $meta['remarks'] ?? null,
                'scanned_at' => now(),
                'device_info' => $meta['device_info'] ?? null,
                'request_id' => $requestId,
            ]);

            $statusArrived = LkpStatus::where('code', 'ARRIVED_AT_DESTINATION')->where('type', 'SHIPMENT_STATUS')->firstOrFail();
            $shipment->status_id = $statusArrived->id;
            $shipment->save();

            $locationName = $this->getLocationName($scan->location_type, $scan->location_id);
            $this->trackingService->addTrackingUpdate($shipment->id, $statusArrived->id, $locationName, "Shipment arrived at {$locationName}", $user->id, false);
            
            $this->auditService->log('SCAN_ENGINE', 'IN_SCAN', \App\Models\Shipment::class, $shipment->id, [], ['status' => 'ARRIVED_AT_DESTINATION'], 'In scan performed');

            return ['status' => 'success', 'scan' => $scan];
        });
    }

    protected function validateOutScan(Shipment $shipment, Bag $bag, User $user)
    {
        if ($shipment->trashed()) {
            throw new Exception("Cannot process soft-deleted shipment.");
        }

        if ($shipment->status->code !== 'BAGGED') {
            throw new Exception("Shipment must be BAGGED to perform OUT_SCAN.");
        }

        if ($bag->status->code !== 'DISPATCHED') {
            throw new Exception("Bag must be DISPATCHED to perform OUT_SCAN.");
        }

        $userLocType = $this->getUserLocationType($user);
        $userLocId = $this->getUserLocationId($user);

        if (!$userLocId) {
            if (!$user->hasRole(['Super Admin', 'Admin', 'Operations Manager'])) {
                throw new Exception("User is not assigned to a valid location.");
            }
        } else {
            // OUT_SCAN should be at the bag's source
            if ($bag->source_type !== $userLocType || $bag->source_id !== $userLocId) {
                if (!$user->hasRole(['Super Admin', 'Admin', 'Operations Manager'])) {
                    throw new Exception("User location does not match Bag source.");
                }
            }
        }
    }

    protected function validateInScan(Shipment $shipment, User $user)
    {
        if ($shipment->trashed()) {
            throw new Exception("Cannot process soft-deleted shipment.");
        }

        if ($shipment->status->code !== 'IN_TRANSIT') {
            throw new Exception("Shipment must be IN_TRANSIT to perform IN_SCAN.");
        }

        $latestScan = ShipmentScan::where('shipment_id', $shipment->id)
            ->whereIn('scan_type', ['OUT_SCAN', 'IN_SCAN'])
            ->orderBy('scanned_at', 'desc')
            ->first();

        if (!$latestScan || $latestScan->scan_type !== 'OUT_SCAN') {
            throw new Exception("IN_SCAN without OUT_SCAN is invalid.");
        }

        $userLocType = $this->getUserLocationType($user);
        $userLocId = $this->getUserLocationId($user);

        if (!$userLocId) {
            if (!$user->hasRole(['Super Admin', 'Admin', 'Operations Manager'])) {
                throw new Exception("User is not assigned to a valid location.");
            }
        } else {
            // Get the bag destination from the latest out scan
            $bag = $latestScan->bag;
            if ($bag && ($bag->destination_type !== $userLocType || $bag->destination_id !== $userLocId)) {
                if (!$user->hasRole(['Super Admin', 'Admin', 'Operations Manager'])) {
                    throw new Exception("User location does not match Bag destination.");
                }
            }
        }
    }

    protected function getUserLocationType(User $user): ?string
    {
        if ($user->branch_id) {
            return \App\Models\Branch::class;
        }
        if ($user->hub_id) {
            return \App\Models\Hub::class;
        }
        return null;
    }

    protected function getUserLocationId(User $user): ?string
    {
        if ($user->branch_id) {
            return $user->branch_id;
        }
        if ($user->hub_id) {
            return $user->hub_id;
        }
        return null;
    }

    protected function getLocationName(?string $type, ?string $id): string
    {
        if ($type === \App\Models\Branch::class && $id) {
            $branch = \App\Models\Branch::find($id);
            return $branch ? $branch->name . ' (Branch)' : 'Unknown Branch';
        }
        if ($type === \App\Models\Hub::class && $id) {
            $hub = \App\Models\Hub::find($id);
            return $hub ? $hub->name . ' (Hub)' : 'Unknown Hub';
        }
        return 'System';
    }

    /**
     * Foundation for scanning a shipment via hardware/mobile.
     */
    public function scanShipment(string $barcodeData, string $deviceId, string $locationId): array
    {
        $payload = $this->decodePayload($barcodeData);
        return [
            'status' => 'success',
            'entity' => 'shipment',
            'tracking_number' => $payload['id'] ?? $barcodeData,
        ];
    }

    public function scanBag(string $barcodeData, string $deviceId, string $locationId): array
    {
        $payload = $this->decodePayload($barcodeData);
        return [
            'status' => 'success',
            'entity' => 'bag',
            'bag_number' => $payload['id'] ?? $barcodeData,
        ];
    }

    public function scanManifest(string $barcodeData, string $deviceId, string $locationId): array
    {
        $payload = $this->decodePayload($barcodeData);
        return [
            'status' => 'success',
            'entity' => 'manifest',
            'manifest_number' => $payload['id'] ?? $barcodeData,
        ];
    }

    protected function decodePayload(string $data): array
    {
        $decoded = json_decode($data, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
        return ['id' => $data];
    }
}
