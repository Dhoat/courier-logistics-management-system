<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Exceptions\BusinessException;

class EnsureIdempotency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only POST, PUT, PATCH need idempotency ideally, but we will enforce it wherever applied.
        if (! $request->header('X-Request-ID')) {
            throw new BusinessException(
                'Missing X-Request-ID header for idempotent operation.',
                'ERR_MISSING_IDEMPOTENCY_KEY',
                [],
                400
            );
        }

        // Idempotency validation happens inside the Service logic to avoid locking issues across requests.
        // This middleware ensures the header is present and potentially formats it if needed.

        return $next($request);
    }
}
