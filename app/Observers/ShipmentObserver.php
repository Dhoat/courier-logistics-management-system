<?php

namespace App\Observers;

use App\Models\Shipment;
use App\Services\AuditService;

class ShipmentObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(Shipment $shipment): void
    {
        $this->auditService->log(
            'Shipment',
            'CREATE',
            Shipment::class,
            $shipment->awb_number ?? $shipment->id,
            null,
            $shipment->toArray()
        );
    }

    public function updated(Shipment $shipment): void
    {
        $changes = $shipment->getChanges();
        $original = array_intersect_key($shipment->getOriginal(), $changes);

        // Don't log if only updated_at changed
        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        $action = isset($changes['status_id']) ? 'STATUS_CHANGE' : 'UPDATE';

        $this->auditService->log(
            'Shipment',
            $action,
            Shipment::class,
            $shipment->awb_number ?? $shipment->id,
            $original,
            $changes
        );
    }

    public function deleted(Shipment $shipment): void
    {
        $this->auditService->log(
            'Shipment',
            'SOFT_DELETE',
            Shipment::class,
            $shipment->awb_number ?? $shipment->id,
            $shipment->toArray(),
            null
        );
    }

    public function restored(Shipment $shipment): void
    {
        $this->auditService->log(
            'Shipment',
            'RESTORE',
            Shipment::class,
            $shipment->awb_number ?? $shipment->id,
            null,
            $shipment->toArray()
        );
    }

    public function forceDeleted(Shipment $shipment): void
    {
        $this->auditService->log(
            'Shipment',
            'FORCE_DELETE',
            Shipment::class,
            $shipment->awb_number ?? $shipment->id,
            $shipment->toArray(),
            null
        );
    }
}
