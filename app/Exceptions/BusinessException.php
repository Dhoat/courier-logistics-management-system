<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class BusinessException extends Exception
{
    protected string $errorCode;
    protected array $errors;
    protected int $statusCode;
    protected string $traceId;

    public function __construct(
        string $message,
        string $errorCode = 'ERR_BUSINESS_LOGIC',
        array $errors = [],
        int $statusCode = 400
    ) {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->errors = $errors;
        $this->statusCode = $statusCode;
        $this->traceId = request()->header('X-Request-ID') ?? (string) Str::uuid();
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getTraceId(): string
    {
        return $this->traceId;
    }

    /**
     * Render the exception into an HTTP response.
     */
    public function render($request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error_code' => $this->getErrorCode(),
            'trace_id' => $this->getTraceId(),
            'message' => $this->getMessage(),
            'errors' => $this->getErrors(),
        ], $this->getStatusCode());
    }
}
