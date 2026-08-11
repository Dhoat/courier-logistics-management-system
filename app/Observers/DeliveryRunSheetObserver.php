<?php

namespace App\Observers;

use App\Models\DeliveryRunSheet;
use App\Services\AuditService;

class DeliveryRunSheetObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(DeliveryRunSheet $drs): void
    {
        $this->auditService->log(
            'DRS',
            'CREATE',
            DeliveryRunSheet::class,
            $drs->drs_number ?? $drs->id,
            null,
            $drs->toArray()
        );
    }

    public function updated(DeliveryRunSheet $drs): void
    {
        $changes = $drs->getChanges();
        $original = array_intersect_key($drs->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        $action = isset($changes['status']) ? 'STATUS_CHANGE' : 'UPDATE';

        $this->auditService->log(
            'DRS',
            $action,
            DeliveryRunSheet::class,
            $drs->drs_number ?? $drs->id,
            $original,
            $changes
        );
    }

    public function deleted(DeliveryRunSheet $drs): void
    {
        $this->auditService->log(
            'DRS',
            'SOFT_DELETE',
            DeliveryRunSheet::class,
            $drs->drs_number ?? $drs->id,
            $drs->toArray(),
            null
        );
    }

    public function restored(DeliveryRunSheet $drs): void
    {
        $this->auditService->log(
            'DRS',
            'RESTORE',
            DeliveryRunSheet::class,
            $drs->drs_number ?? $drs->id,
            null,
            $drs->toArray()
        );
    }

    public function forceDeleted(DeliveryRunSheet $drs): void
    {
        $this->auditService->log(
            'DRS',
            'FORCE_DELETE',
            DeliveryRunSheet::class,
            $drs->drs_number ?? $drs->id,
            $drs->toArray(),
            null
        );
    }
}
