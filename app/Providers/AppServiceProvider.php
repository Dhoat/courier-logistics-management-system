<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Failed;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Contracts\FileScannerInterface::class,
            \App\Services\NullScanner::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Default API Rate Limiter (Fallback for general api routes)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Rate Limiter: Tracking API (60/min)
        RateLimiter::for('tracking', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip())->response(function (Request $request) {
                Log::warning('Rate limit exceeded: tracking API', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Too many requests on tracking API. Please try again in a minute.',
                    'data' => null
                ], 429);
            });
        });

        // Rate Limiter: Contact Lead API (5/min)
        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function (Request $request) {
                Log::warning('Rate limit exceeded: contact API abuse attempt', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Too many contact submissions. Please try again later.',
                    'data' => null
                ], 429);
            });
        });

        // Rate Limiter: Franchise Lead API (5/min)
        RateLimiter::for('franchise', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function (Request $request) {
                Log::warning('Rate limit exceeded: franchise API abuse attempt', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Too many franchise applications. Please try again later.',
                    'data' => null
                ], 429);
            });
        });

        // Rate Limiter: Careers Lead API (3/min)
        RateLimiter::for('careers', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip())->response(function (Request $request) {
                Log::warning('Rate limit exceeded: careers API abuse attempt', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Too many career applications. Please try again later.',
                    'data' => null
                ], 429);
            });
        });

        // Monitor Failed Authentication Attempts
        Event::listen(Failed::class, function (Failed $event) {
            Log::warning('Failed authentication attempt detected', [
                'email' => $event->credentials['email'] ?? 'unknown',
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);
        });
    }
}
