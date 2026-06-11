<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TrackingController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Restricted Access Landing Page
Route::get('/', function () {
    return view('public.restricted');
})->name('restricted');

// Public Tracking Page
Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking');

