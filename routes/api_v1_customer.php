<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CustomerApiController;

// Apply StructuredLoggingMiddleware to all customer routes
Route::middleware([\App\Http\Middleware\StructuredLoggingMiddleware::class])->group(function () {
    Route::get('/health', function() {
        return response()->json([
            'success' => true,
            'message' => 'Customer API is healthy',
            'data' => ['timestamp' => now()]
        ]);
    });

    Route::post('/login', [CustomerApiController::class, 'login']);
    Route::post('/register', [CustomerApiController::class, 'register']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/shipments', [CustomerApiController::class, 'shipments']);
        Route::get('/invoices', [CustomerApiController::class, 'invoices']);
    });
});
