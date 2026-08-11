<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiVersionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $version): Response
    {
        // Set the version as an attribute for reference if needed
        $request->attributes->set('api_version', $version);
        
        // Add header to response
        $response = $next($request);
        $response->headers->set('X-API-Version', $version);
        
        return $response;
    }
}
