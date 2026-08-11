<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class QueueFailoverService
{
    public static function dispatch($job, string $type = 'default')
    {
        try {
            // Check if redis is alive
            Redis::connection()->ping();
            dispatch($job);
        } catch (\Exception $e) {
            Log::warning("Redis unavailable. Applying Failover Strategy for {$type} job.");
            
            if (in_array($type, ['financial', 'shipment'])) {
                Log::info("Falling back to database queue for {$type} job.");
                dispatch($job)->onConnection('database');
            } elseif ($type === 'notification') {
                Log::info("Delaying notification job due to Redis outage.");
                dispatch($job)->onConnection('database')->delay(now()->addMinutes(15));
            } elseif ($type === 'heartbeat') {
                Log::warning("Discarding heartbeat job due to Redis outage.");
            } else {
                dispatch($job)->onConnection('database');
            }
        }
    }
}
