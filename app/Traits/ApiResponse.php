<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

trait ApiResponse
{
    /**
     * Standard success response.
     */
    protected function success(mixed $data = [], string $message = 'Success', int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Standard error response.
     */
    protected function error(string $message, string $errorCode = 'ERR_INTERNAL', array $errors = [], int $statusCode = 400, string $traceId = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error_code' => $errorCode,
            'trace_id' => $traceId ?? request()->header('X-Request-ID') ?? (string) Str::uuid(),
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }
}
