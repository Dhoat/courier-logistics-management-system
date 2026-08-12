<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Validation\ValidationException;

use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // Legacy deprecated APIs
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Public APIs
            \Illuminate\Support\Facades\Route::middleware(['api', 'throttle:public_api', \App\Http\Middleware\ApiRequestLogger::class, \App\Http\Middleware\ApiVersionMiddleware::class.':v1'])
                ->prefix('api/v1/public')
                ->group(__DIR__.'/../routes/api_v1_public.php');

            // Customer APIs
            \Illuminate\Support\Facades\Route::middleware(['api', 'throttle:customer_api', \App\Http\Middleware\ApiRequestLogger::class, \App\Http\Middleware\ApiVersionMiddleware::class.':v1'])
                ->prefix('api/v1/customer')
                ->group(__DIR__.'/../routes/api_v1_customer.php');

            // Driver APIs
            \Illuminate\Support\Facades\Route::middleware(['api', 'throttle:driver_api', \App\Http\Middleware\ApiRequestLogger::class, \App\Http\Middleware\ApiVersionMiddleware::class.':v1'])
                ->prefix('api/v1/driver')
                ->group(__DIR__.'/../routes/api_v1_driver.php');
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
                  $middleware->trustProxies(at: '*');
      
  $middleware->alias([
            'api.version' => \App\Http\Middleware\ApiVersionMiddleware::class,
            'idempotency' => \App\Http\Middleware\EnsureIdempotency::class,
            'driver.version' => \App\Http\Middleware\EnforceDriverAppVersion::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
        // Note: ensureIdempotency can be attached at route level where needed.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'ERR_NOT_FOUND',
                    'trace_id' => $request->header('X-Request-ID') ?? (string) \Illuminate\Support\Str::uuid(),
                    'message' => 'Record or Route not found.',
                    'errors' => []
                ], 404);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                Log::warning('Public API Validation Failure', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'errors' => $e->errors(),
                    'user_agent' => $request->userAgent()
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'ERR_VALIDATION',
                    'trace_id' => $request->header('X-Request-ID') ?? (string) \Illuminate\Support\Str::uuid(),
                    'message' => 'Validation Error',
                    'errors' => $e->errors()
                ], 422);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'ERR_UNAUTHORIZED',
                    'trace_id' => $request->header('X-Request-ID') ?? (string) \Illuminate\Support\Str::uuid(),
                    'message' => 'Unauthenticated.',
                    'errors' => []
                ], 401);
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                $statusCode = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getStatusCode() : 500;
                $message = ($statusCode === 500 && !config('app.debug')) ? 'Internal Server Error' : $e->getMessage();
                
                return response()->json([
                    'success' => false,
                    'error_code' => 'ERR_INTERNAL',
                    'trace_id' => $request->header('X-Request-ID') ?? (string) \Illuminate\Support\Str::uuid(),
                    'message' => $message,
                    'errors' => []
                ], $statusCode);
            }
        });
    })->create();
