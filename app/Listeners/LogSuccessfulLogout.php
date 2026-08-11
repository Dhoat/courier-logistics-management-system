<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Logout;
use App\Services\AuditService;

class LogSuccessfulLogout
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function handle(Logout $event): void
    {
        $user = $event->user;
        
        if ($user) {
            $this->auditService->log(
                'Authentication',
                'LOGOUT',
                get_class($user),
                $user->id,
                null,
                null,
                'User logged out successfully'
            );
        }
    }
}
