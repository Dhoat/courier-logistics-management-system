<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;

class ApiRequestLogger
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $response = $next($request);
        $durationMs = round((microtime(true) - $startTime) * 1000, 2);

        // Async log to avoid blocking response
        dispatch(function () use ($request, $response, $durationMs) {
            DB::table('api_request_logs')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'request_id' => $request->header('X-Request-ID') ?? (string) \Illuminate\Support\Str::uuid(),
                'user_id' => auth()->id(), // Polymorphic/Null if guest
                'device_id' => $request->header('X-Device-ID'),
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'response_time_ms' => $durationMs,
                'status_code' => $response->getStatusCode(),
                'created_at' => now(),
            ]);
        })->afterResponse();

        return $response;
    }
}
