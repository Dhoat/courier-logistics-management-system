<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class Phase92QueueHardeningTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_queue_idempotency_for_sms_jobs(): void
    {
        $job1 = new \App\Jobs\SendSmsJob('+1234567890', 'Test', 'DELIVERY_UPDATE', '123', 'OUT_FOR_DELIVERY');
        $job2 = new \App\Jobs\SendSmsJob('+1234567890', 'Test 2', 'DELIVERY_UPDATE', '123', 'OUT_FOR_DELIVERY');

        $this->assertEquals($job1->uniqueId(), $job2->uniqueId());
        
        $job3 = new \App\Jobs\SendSmsJob('+1234567890', 'Test 3', 'DELIVERY_UPDATE', '123', 'DELIVERED');
        $this->assertNotEquals($job1->uniqueId(), $job3->uniqueId());
    }

    public function test_circuit_breaker_pattern(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        $circuitBreaker = new \App\Services\CircuitBreakerService('test_gateway', 3);

        $this->assertTrue($circuitBreaker->isAvailable());

        $circuitBreaker->recordFailure();
        $circuitBreaker->recordFailure();
        
        $this->assertTrue($circuitBreaker->isAvailable());

        $circuitBreaker->recordFailure();
        $this->assertFalse($circuitBreaker->isAvailable());

        $circuitBreaker->recordSuccess();
        $this->assertTrue($circuitBreaker->isAvailable());
    }

    public function test_after_commit_behavior(): void
    {
        $config = config('queue.connections.redis.after_commit');
        $this->assertTrue($config);
    }

    public function test_redis_failover_service_exists(): void
    {
        $this->assertTrue(class_exists(\App\Services\QueueFailoverService::class));
    }
}
