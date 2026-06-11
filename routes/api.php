<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\PublicApiController;
use App\Http\Controllers\Api\V1\AuthApiController;

Route::prefix('v1')->group(function () {
    
    // Public APIs
    Route::get('/tracking/{awb}', [PublicApiController::class, 'track'])->middleware('throttle:tracking');
    Route::post('/contact', [PublicApiController::class, 'contact'])->middleware('throttle:contact');
    Route::post('/franchise', [PublicApiController::class, 'franchise'])->middleware('throttle:franchise');
    Route::post('/careers', [PublicApiController::class, 'careers'])->middleware('throttle:careers');

    // Internal Authentication API
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1'); // Rate limit login strictly

    // Protected APIs
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/profile', [AuthApiController::class, 'profile']);
    });

});
