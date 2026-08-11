<?php

namespace App\Services;

use App\Repositories\Contracts\ManifestRepositoryInterface;
use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Models\Manifest;
use App\Models\ManifestShipment;
use Illuminate\Support\Facades\DB;
use Exception;

class ManifestService
{
    protected ManifestRepositoryInterface $manifestRepository;
    protected ShipmentRepositoryInterface $shipmentRepository;
    protected TrackingService $trackingService;
    protected AuditService $auditService;

    public function __construct(
        ManifestRepositoryInterface $manifestRepository,
        ShipmentRepositoryInterface $shipmentRepository,
        TrackingService $trackingService,
        AuditService $auditService
    ) {
        $this->manifestRepository = $manifestRepository;
        $this->shipmentRepository = $shipmentRepository;
        $this->trackingService = $trackingService;
        $this->auditService = $auditService;
    }

    private function getStatusId(string $code, string $type): string
    {
        return \App\Models\LkpStatus::where('code', $code)->where('type', $type)->firstOrFail()->id;
    }

    private function generateManifestNumber(): string
    {
        $sequence = \App\Models\NumberSequence::where('type', 'MANIFEST')->lockForUpdate()->first();
        if (!$sequence) {
            return 'MNF-' . strtoupper(uniqid()); // Fallback if sequence is missing
        }

        $currentValue = $sequence->current_value + 1;
        $sequence->current_value = $currentValue;
        $sequence->save();

        $paddedValue = str_pad($currentValue, $sequence->pad_length, '0', STR_PAD_LEFT);
        $prefix = $sequence->prefix ?? '';
        $suffix = $sequence->suffix ?? '';

        return $prefix . $paddedValue . $suffix;
    }

    public function recalculateMetrics(Manifest $manifest): void
    {
        $shipments = $manifest->manifestShipments()->with('shipment')->get();
        
        $count = $shipments->count();
        $weight = 0;
        $codAmount = 0;

        foreach ($shipments as $ms) {
            if ($ms->shipment) {
                $weight += (float) $ms->shipment->weight;
                $codAmount += (float) $ms->shipment->cod_amount;
            }
        }

        $manifest->update([
            'shipment_count' => $count,
            'total_weight' => $weight,
            'total_cod_amount' => $codAmount,
        ]);
    }

    public function createManifest(array $data): Manifest
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['manifest_number'])) {
                $data['manifest_number'] = $this->generateManifestNumber();
            }
            if (empty($data['status_id'])) {
                $data['status_id'] = $this->getStatusId('DRAFT', 'MANIFEST_STATUS');
            }

            return $this->manifestRepository->create($data);
        });
    }

    public function addShipmentsToManifest(string $manifestId, array $shipmentIds): bool
    {
        return DB::transaction(function () use ($manifestId, $shipmentIds) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'DRAFT') {
                throw new Exception("Shipments can only be added when Manifest is in DRAFT status.");
            }

            $manifestedShipmentStatusId = $this->getStatusId('MANIFESTED', 'SHIPMENT_STATUS');

            foreach ($shipmentIds as $shipmentId) {
                $shipment = \App\Models\Shipment::lockForUpdate()->findOrFail($shipmentId);

                if ($shipment->status && $shipment->status->code !== 'BOOKED') {
                    throw new Exception("Only BOOKED shipments can be added. Shipment {$shipment->awb_number} is {$shipment->status->code}.");
                }

                $exists = ManifestShipment::where('shipment_id', $shipmentId)->exists();
                if ($exists) {
                    throw new Exception("Shipment {$shipment->awb_number} is already added to a manifest.");
                }

                ManifestShipment::create([
                    'manifest_id' => $manifestId,
                    'shipment_id' => $shipmentId,
                    'status_id' => $manifest->status_id
                ]);

                // Update shipment status to MANIFESTED
                $this->shipmentRepository->update($shipmentId, ['status_id' => $manifestedShipmentStatusId]);

                // Tracking
                $this->trackingService->addTrackingUpdate(
                    $shipmentId,
                    $manifestedShipmentStatusId,
                    'Origin',
                    "Added to Manifest {$manifest->manifest_number}",
                    auth()->id()
                );

                // Audit Log
                $this->auditService->log(
                    'Manifest',
                    'ADD_SHIPMENT',
                    Manifest::class,
                    $manifest->manifest_number ?? $manifest->id,
                    null,
                    ['shipment_id' => $shipmentId]
                );
            }
            
            $this->recalculateMetrics($manifest);
            
            return true;
        });
    }

    public function removeShipmentsFromManifest(string $manifestId, array $shipmentIds, bool $isCancellation = false): bool
    {
        return DB::transaction(function () use ($manifestId, $shipmentIds, $isCancellation) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'DRAFT') {
                throw new Exception("Shipments can only be removed when Manifest is in DRAFT status.");
            }

            $bookedStatusId = $this->getStatusId('BOOKED', 'SHIPMENT_STATUS');

            foreach ($shipmentIds as $shipmentId) {
                $shipment = \App\Models\Shipment::lockForUpdate()->findOrFail($shipmentId);
                ManifestShipment::where('manifest_id', $manifestId)
                                ->where('shipment_id', $shipmentId)
                                ->delete();

                // Revert to BOOKED
                $this->shipmentRepository->update($shipmentId, ['status_id' => $bookedStatusId]);

                // Tracking
                $trackingMessage = $isCancellation 
                    ? "Manifest {$manifest->manifest_number} Cancelled"
                    : "Removed from Manifest {$manifest->manifest_number}";

                $this->trackingService->addTrackingUpdate(
                    $shipmentId,
                    $bookedStatusId,
                    'Origin',
                    $trackingMessage,
                    auth()->id()
                );

                if (!$isCancellation) {
                    // Audit Log (Cancellation handles its own audit log)
                    $this->auditService->log(
                        'Manifest',
                        'REMOVE_SHIPMENT',
                        Manifest::class,
                        $manifest->manifest_number ?? $manifest->id,
                        ['shipment_id' => $shipmentId],
                        null
                    );
                }
            }

            $this->recalculateMetrics($manifest);

            return true;
        });
    }

    public function sealManifest(string $manifestId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $updatedBy) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'DRAFT') {
                throw new Exception("Only DRAFT manifest can be sealed.");
            }

            if ($manifest->shipment_count < 1) {
                throw new Exception("At least one shipment is required to seal the manifest.");
            }

            $statusId = $this->getStatusId('SEALED', 'MANIFEST_STATUS');
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);

            // Add tracking to all shipments per instructions
            foreach ($manifest->manifestShipments as $ms) {
                $this->trackingService->addTrackingUpdate(
                    $ms->shipment_id,
                    $statusId, // Informational status
                    'Origin',
                    "Manifest {$manifest->manifest_number} sealed",
                    $updatedBy,
                    false
                );
            }

            $this->auditService->log(
                'Manifest',
                'SEAL',
                Manifest::class,
                $manifest->manifest_number ?? $manifest->id,
                ['status' => 'DRAFT'],
                ['status' => 'SEALED']
            );

            return true;
        });
    }

    public function dispatchManifest(string $manifestId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $updatedBy) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'SEALED') {
                throw new Exception("Only SEALED manifest can be dispatched.");
            }

            $statusId = $this->getStatusId('DISPATCHED', 'MANIFEST_STATUS');
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);

            // Add tracking to all shipments per instructions
            foreach ($manifest->manifestShipments as $ms) {
                $this->trackingService->addTrackingUpdate(
                    $ms->shipment_id,
                    $statusId, // Informational status
                    'Transit',
                    "Manifest {$manifest->manifest_number} dispatched",
                    $updatedBy,
                    false
                );
            }

            $this->auditService->log(
                'Manifest',
                'DISPATCH',
                Manifest::class,
                $manifest->manifest_number ?? $manifest->id,
                ['status' => 'SEALED'],
                ['status' => 'DISPATCHED']
            );

            return true;
        });
    }

    public function receiveManifest(string $manifestId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $updatedBy) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'DISPATCHED') {
                throw new Exception("Only DISPATCHED manifest can be received.");
            }

            if ($manifest->shipment_count < 1 && $manifest->manifestShipments()->count() < 1) {
                // Technically can be received empty if it was dispatched empty (though sealed requires > 0)
                // We'll let it pass, but user requested "Validate Receive action against empty manifests".
                throw new Exception("Cannot receive an empty manifest.");
            }

            $statusId = $this->getStatusId('RECEIVED', 'MANIFEST_STATUS');
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);

            // Add tracking to all shipments per instructions
            foreach ($manifest->manifestShipments as $ms) {
                $this->trackingService->addTrackingUpdate(
                    $ms->shipment_id,
                    $statusId, // Informational status
                    'Destination',
                    "Manifest {$manifest->manifest_number} received",
                    $updatedBy,
                    false
                );
            }

            $this->auditService->log(
                'Manifest',
                'RECEIVE',
                Manifest::class,
                $manifest->manifest_number ?? $manifest->id,
                ['status' => 'DISPATCHED'],
                ['status' => 'RECEIVED']
            );

            return true;
        });
    }

    public function cancelManifest(string $manifestId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $updatedBy) {
            $manifest = Manifest::lockForUpdate()->findOrFail($manifestId);

            if ($manifest->status->code !== 'DRAFT') {
                throw new Exception("Only DRAFT manifest can be cancelled.");
            }

            // Remove all shipments to cleanly revert them to BOOKED
            $shipmentIds = $manifest->manifestShipments()->pluck('shipment_id')->toArray();
            if (!empty($shipmentIds)) {
                $this->removeShipmentsFromManifest($manifestId, $shipmentIds, true);
            }

            $statusId = $this->getStatusId('CANCELLED', 'MANIFEST_STATUS');
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);

            $this->auditService->log(
                'Manifest',
                'CANCEL',
                Manifest::class,
                $manifest->manifest_number ?? $manifest->id,
                ['status' => 'DRAFT'],
                ['status' => 'CANCELLED']
            );

            return true;
        });
    }
}
