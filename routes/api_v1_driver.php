<?php

use Illuminate\Support\Facades\Route;

// Strictly Driver APIs using Sanctum Guard (Users Provider)

Route::get('/health', function() {
    return response()->json([
        'success' => true,
        'message' => 'Driver API is healthy',
        'data' => ['timestamp' => now()]
    ]);
});

// Scaffold
Route::post('/login', function() { /* To be implemented */ });

Route::middleware(['auth:driver', 'driver.version'])->group(function () {
    Route::post('/logout', function() { /* To be implemented */ });
    Route::get('/tasks', function() { /* To be implemented */ });
    Route::post('/tasks/{id}/accept', function() { /* To be implemented */ });
    Route::post('/location', function() { /* To be implemented */ });
});
