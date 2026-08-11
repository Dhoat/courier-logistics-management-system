<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StructuredLoggingMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $requestId = $request->header('X-Request-ID') ?? (string) Str::uuid();
        
        $context = [
            'request_id' => $requestId,
            'ip_address' => $request->ip(),
            'user_id' => $request->user()?->id,
        ];

        // Capture AWB if present in the route parameter or request payload
        $awb = $request->route('awb') ?? $request->input('awb_number') ?? $request->input('awb');
        if ($awb) {
            $context['awb_number'] = $awb;
        }

        // Apply structured logging context globally for this request
        Log::withContext($context);

        $response = $next($request);

        // Append request ID to response header for tracing
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
