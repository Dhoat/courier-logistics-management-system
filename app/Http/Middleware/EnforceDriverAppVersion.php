<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\SystemFeature;

class EnforceDriverAppVersion
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // For phase 9.1 we fetch the minimum app version from SystemFeature
        $minVersion = SystemFeature::where('key', 'driver_app_min_version')->value('remarks') ?? '1.0.0';
        
        $clientVersion = $request->header('App-Version');
        
        if ($clientVersion && version_compare($clientVersion, $minVersion, '<')) {
            return response()->json([
                'success' => false,
                'error_code' => 'FORCE_UPDATE',
                'message' => 'Your app version is no longer supported. Please update to the latest version.',
                'data' => [
                    'min_version' => $minVersion,
                ]
            ], 426); // 426 Upgrade Required
        }

        return $next($request);
    }
}
