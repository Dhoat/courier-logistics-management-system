<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\PublicApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\RateCardApiController;
use App\Http\Controllers\Api\V1\NdrController;
use App\Http\Controllers\Api\V1\RtoController;
use App\Http\Controllers\Api\V1\PodController;
use App\Http\Controllers\Api\V1\FinanceController;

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
        
        // Rate Engine API
        Route::post('/rates/calculate', [RateCardApiController::class, 'calculate'])->middleware('throttle:60,1');
        
        // NDR API
        Route::get('/ndr-reasons', [NdrController::class, 'getReasons']);
        Route::post('/shipments/{id}/ndr', [NdrController::class, 'logNdr']);

        // RTO API
        Route::post('/shipments/{id}/rto', [RtoController::class, 'store']);
        Route::get('/rtos', [RtoController::class, 'index']);
        Route::get('/rtos/{id}', [RtoController::class, 'show']);

        // POD API
        Route::post('/shipments/{id}/generate-otp', [PodController::class, 'generateOtp']);
        Route::post('/shipments/{id}/verify-otp', [PodController::class, 'verifyOtp']);
        Route::post('/shipments/{id}/deliver', [PodController::class, 'deliver']);
        Route::get('/shipments/{id}/pod', [PodController::class, 'downloadPod']);
        
        // Finance API
        Route::get('/invoices', [FinanceController::class, 'getInvoices']);
        Route::get('/invoices/{id}', [FinanceController::class, 'getInvoice']);
        Route::get('/invoices/{id}/download', [FinanceController::class, 'downloadInvoice'])->name('api.v1.invoices.download');
        Route::get('/ledger', [FinanceController::class, 'getLedger']);
        Route::get('/cod-settlements', [FinanceController::class, 'getCodSettlements']);
    });

});
