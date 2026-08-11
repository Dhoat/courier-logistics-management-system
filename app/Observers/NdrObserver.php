<?php

namespace App\Observers;

use App\Models\Ndr;
use App\Services\AuditService;

class NdrObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(Ndr $ndr): void
    {
        $this->auditService->log(
            'NDR',
            'CREATE',
            Ndr::class,
            $ndr->id,
            null,
            $ndr->toArray()
        );
    }

    public function updated(Ndr $ndr): void
    {
        $changes = $ndr->getChanges();
        $original = array_intersect_key($ndr->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        $action = isset($changes['status']) ? 'STATUS_CHANGE' : 'UPDATE';

        $this->auditService->log(
            'NDR',
            $action,
            Ndr::class,
            $ndr->id,
            $original,
            $changes
        );
    }
}
