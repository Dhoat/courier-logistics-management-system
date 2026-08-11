<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CustomerApiController;
use App\Http\Controllers\Api\V1\PublicTrackingApiController;

// Apply StructuredLoggingMiddleware to all public routes
Route::middleware([\App\Http\Middleware\StructuredLoggingMiddleware::class])->group(function () {
    Route::get('/health', function() {
        return response()->json([
            'success' => true,
            'message' => 'Public API is healthy',
            'data' => ['timestamp' => now()]
        ]);
    });

    Route::get('/track/{awb}', [PublicTrackingApiController::class, 'track']);
    Route::post('/pickup-request', [CustomerApiController::class, 'pickupRequest']);
});
