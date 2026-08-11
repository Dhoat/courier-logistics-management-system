<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AuditService;

class UserObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(User $user): void
    {
        $this->auditService->log(
            'User',
            'CREATE',
            User::class,
            $user->id,
            null,
            $user->toArray()
        );
    }

    public function updated(User $user): void
    {
        $changes = $user->getChanges();
        $original = array_intersect_key($user->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        $this->auditService->log(
            'User',
            'UPDATE',
            User::class,
            $user->id,
            $original,
            $changes
        );
    }
}
