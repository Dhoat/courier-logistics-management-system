<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Services\AuditService;

class LogSuccessfulLogin
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function handle(Login $event): void
    {
        $user = $event->user;

        $this->auditService->log(
            'Authentication',
            'LOGIN',
            get_class($user),
            $user->id,
            null,
            ['email' => $user->email],
            'User logged in successfully'
        );
    }
}
