<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebController;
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

// Static Pages
Route::get('/', [WebController::class, 'home'])->name('home');
Route::get('/about-us', [WebController::class, 'about'])->name('about');
Route::get('/services', [WebController::class, 'services'])->name('services');
Route::get('/network', [WebController::class, 'network'])->name('network');
Route::get('/privacy-policy', [WebController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [WebController::class, 'terms'])->name('terms');

// Tracking Page
Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking');

// Forms & Submissions
Route::get('/contact-us', [WebController::class, 'contact'])->name('contact');
Route::post('/contact-us', [WebController::class, 'storeContact'])->name('contact.store');

Route::get('/franchise', [WebController::class, 'franchise'])->name('franchise');
Route::post('/franchise', [WebController::class, 'storeFranchise'])->name('franchise.store');

Route::get('/careers', [WebController::class, 'careers'])->name('careers');
Route::post('/careers', [WebController::class, 'storeCareer'])->name('careers.store');
