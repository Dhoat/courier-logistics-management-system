<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CircuitBreakerService
{
    private string $serviceName;
    private int $failureThreshold;
    private int $retryTimeout; // in seconds

    public function __construct(string $serviceName, int $failureThreshold = 5, int $retryTimeout = 300)
    {
        $this->serviceName = $serviceName;
        $this->failureThreshold = $failureThreshold;
        $this->retryTimeout = $retryTimeout;
    }

    public function isAvailable(): bool
    {
        $failures = Cache::get($this->getFailureKey(), 0);
        return $failures < $this->failureThreshold;
    }

    public function recordFailure(): void
    {
        $failures = Cache::increment($this->getFailureKey());
        
        if ($failures == 1) {
            // Set expiration on first failure
            Cache::put($this->getFailureKey(), 1, $this->retryTimeout);
        }
    }

    public function recordSuccess(): void
    {
        Cache::forget($this->getFailureKey());
    }

    private function getFailureKey(): string
    {
        return "circuit_breaker:failures:{$this->serviceName}";
    }
}
