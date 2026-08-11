<?php

namespace App\Observers;

use App\Models\Bag;
use App\Services\AuditService;

class BagObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(Bag $bag): void
    {
        $this->auditService->log(
            'Bag',
            'CREATE',
            Bag::class,
            $bag->bag_number ?? $bag->id,
            null,
            $bag->toArray()
        );
    }

    public function updated(Bag $bag): void
    {
        $changes = $bag->getChanges();
        $original = array_intersect_key($bag->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        if (isset($changes['status_id'])) {
            return; // Status changes are logged directly via domain service methods
        }

        $this->auditService->log(
            'Bag',
            'UPDATE',
            Bag::class,
            $bag->bag_number ?? $bag->id,
            $original,
            $changes
        );
    }

    public function deleted(Bag $bag): void
    {
        $this->auditService->log(
            'Bag',
            'SOFT_DELETE',
            Bag::class,
            $bag->bag_number ?? $bag->id,
            $bag->toArray(),
            null
        );
    }

    public function restored(Bag $bag): void
    {
        $this->auditService->log(
            'Bag',
            'RESTORE',
            Bag::class,
            $bag->bag_number ?? $bag->id,
            null,
            $bag->toArray()
        );
    }

    public function forceDeleted(Bag $bag): void
    {
        $this->auditService->log(
            'Bag',
            'FORCE_DELETE',
            Bag::class,
            $bag->bag_number ?? $bag->id,
            $bag->toArray(),
            null
        );
    }
}
