<?php

namespace App\Observers;

use App\Models\Manifest;
use App\Services\AuditService;

class ManifestObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(Manifest $manifest): void
    {
        $this->auditService->log(
            'Manifest',
            'CREATE',
            Manifest::class,
            $manifest->manifest_number ?? $manifest->id,
            null,
            $manifest->toArray()
        );
    }

    public function updated(Manifest $manifest): void
    {
        $changes = $manifest->getChanges();
        $original = array_intersect_key($manifest->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        if (isset($changes['status_id'])) {
            return; // Status changes are logged directly via domain service methods (SEAL, DISPATCH, RECEIVE, CANCEL)
        }

        $this->auditService->log(
            'Manifest',
            'UPDATE',
            Manifest::class,
            $manifest->manifest_number ?? $manifest->id,
            $original,
            $changes
        );
    }

    public function deleted(Manifest $manifest): void
    {
        $this->auditService->log(
            'Manifest',
            'SOFT_DELETE',
            Manifest::class,
            $manifest->manifest_number ?? $manifest->id,
            $manifest->toArray(),
            null
        );
    }

    public function restored(Manifest $manifest): void
    {
        $this->auditService->log(
            'Manifest',
            'RESTORE',
            Manifest::class,
            $manifest->manifest_number ?? $manifest->id,
            null,
            $manifest->toArray()
        );
    }

    public function forceDeleted(Manifest $manifest): void
    {
        $this->auditService->log(
            'Manifest',
            'FORCE_DELETE',
            Manifest::class,
            $manifest->manifest_number ?? $manifest->id,
            $manifest->toArray(),
            null
        );
    }
}
