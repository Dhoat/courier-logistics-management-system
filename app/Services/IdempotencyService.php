<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Exception;

class IdempotencyService
{
    /**
     * Generate a new server-side request_id for critical operations.
     */
    public function generate(): string
    {
        return Str::uuid()->toString();
    }

    /**
     * Validate if a request_id already exists in a given table.
     */
    public function validate(string $table, string $requestId): bool
    {
        return DB::table($table)->where('request_id', $requestId)->exists();
    }

    /**
     * Consume the request_id. Will throw PDOException if duplicate via DB constraints.
     */
    public function consume(string $table, array $data): void
    {
        if (empty($data['request_id'])) {
            throw new Exception("Idempotency key (request_id) is missing.");
        }
        
        // This will naturally throw an integrity constraint violation if duplicate
        DB::table($table)->insert($data);
    }
}
