<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Failed;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Contracts\FileScannerInterface::class,
            \App\Services\NullScanner::class
        );

        // Dynamic Redis fallback check for local development
        $useRedis = config('cache.default') === 'redis' 
            || config('queue.default') === 'redis' 
            || config('session.driver') === 'redis';

        if ($useRedis) {
            $host = config('database.redis.default.host', '127.0.0.1');
            $port = (int) config('database.redis.default.port', 6379);
            
            $connection = @fsockopen($host, $port, $errno, $errstr, 0.05);
            if (!$connection) {
                if (config('cache.default') === 'redis') {
                    config(['cache.default' => 'file']);
                }
                if (config('queue.default') === 'redis') {
                    config(['queue.default' => 'database']);
                }
                if (config('session.driver') === 'redis') {
                    config(['session.driver' => 'file']);
                }
            } else {
                fclose($connection);
            }
        }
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

        // Rate Limiter: Public APIs (60/min)
        RateLimiter::for('public_api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip())->response(function () {
                return response()->json(['success' => false, 'error_code' => 'ERR_RATE_LIMIT', 'message' => 'Too many requests.', 'errors' => []], 429);
            });
        });

        // Rate Limiter: Customer APIs (300/min)
        RateLimiter::for('customer_api', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip())->response(function () {
                return response()->json(['success' => false, 'error_code' => 'ERR_RATE_LIMIT', 'message' => 'Too many requests.', 'errors' => []], 429);
            });
        });

        // Rate Limiter: Driver APIs (600/min)
        RateLimiter::for('driver_api', function (Request $request) {
            return Limit::perMinute(600)->by($request->user()?->id ?: $request->ip())->response(function () {
                return response()->json(['success' => false, 'error_code' => 'ERR_RATE_LIMIT', 'message' => 'Too many requests.', 'errors' => []], 429);
            });
        });

        // Rate Limiter: Auth API (Strict for OTP/Login) (5/min)
        RateLimiter::for('auth_api', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function () {
                return response()->json(['success' => false, 'error_code' => 'ERR_RATE_LIMIT', 'message' => 'Too many login attempts.', 'errors' => []], 429);
            });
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

        // Add Global Create Shipment Button to Header
        FilamentView::registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn (): string => Blade::render('@if(auth()->user() && auth()->user()->hasAnyRole([\'Super Admin\', \'Admin\', \'Operations Manager\', \'Branch Manager\', \'Customer Support\']) && auth()->user()->can(\'create\', App\Models\Shipment::class))
                <div class="flex items-center px-2">
                    <x-filament::button 
                        tag="a" 
                        href="{{ App\Filament\Resources\ShipmentResource::getUrl(\'create\') }}"
                        icon="heroicon-o-plus"
                        size="sm"
                    >
                        Create Shipment
                    </x-filament::button>
                </div>
            @endif')
        );

        // Register Observers for Audit Logging
        \App\Models\Shipment::observe(\App\Observers\ShipmentObserver::class);
        \App\Models\Manifest::observe(\App\Observers\ManifestObserver::class);
        \App\Models\Bag::observe(\App\Observers\BagObserver::class);
        \App\Models\DeliveryRunSheet::observe(\App\Observers\DeliveryRunSheetObserver::class);
        \App\Models\Ndr::observe(\App\Observers\NdrObserver::class);
        \App\Models\Invoice::observe(\App\Observers\InvoiceObserver::class);
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        // Register Audit Event Listeners
        Event::listen(\Illuminate\Auth\Events\Login::class, \App\Listeners\LogSuccessfulLogin::class);
        Event::listen(\Illuminate\Auth\Events\Logout::class, \App\Listeners\LogSuccessfulLogout::class);
    }
}
