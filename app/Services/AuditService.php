<?php

namespace App\Services;

use App\Jobs\CreateAuditLogJob;
use Illuminate\Support\Str;

class AuditService
{
    private array $sensitiveFields = [
        'password',
        'password_confirmation',
        'remember_token',
        'api_key',
        'access_token',
        'refresh_token',
        'otp',
        'secret',
        'private_key',
    ];

    public function log(string $module, string $action, ?string $entityType = null, ?string $entityId = null, ?array $oldValues = null, ?array $newValues = null, ?string $description = null)
    {
        $user = auth()->user();
        $userId = $user?->id;
        $roleName = $user ? $user->roles->first()?->name : 'SYSTEM';

        if (empty($userId)) {
            $roleName = 'SYSTEM';
        }

        $logData = [
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'role_name' => $roleName,
            'module' => $module,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'old_values' => $this->maskSensitiveFields($oldValues),
            'new_values' => $this->maskSensitiveFields($newValues),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'request_id' => $this->getRequestId(),
        ];

        CreateAuditLogJob::dispatch($logData);
    }

    private function maskSensitiveFields(?array $data): ?array
    {
        if (!$data) {
            return null;
        }

        foreach ($data as $key => $value) {
            if (in_array(strtolower($key), $this->sensitiveFields)) {
                $data[$key] = '********';
            } elseif (is_array($value)) {
                $data[$key] = $this->maskSensitiveFields($value);
            }
        }

        return $data;
    }

    private function getRequestId(): string
    {
        if (!request()->hasHeader('X-Request-ID')) {
            request()->headers->set('X-Request-ID', (string) Str::uuid());
        }

        return request()->header('X-Request-ID');
    }
}
