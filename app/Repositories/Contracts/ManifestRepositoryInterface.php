<?php

namespace App\Repositories\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface ManifestRepositoryInterface extends BaseRepositoryInterface
{
    public function findByManifestNumber(string $manifestNumber);
    public function getManifestsBySource(string $sourceType, string $sourceId, int $perPage = 15): LengthAwarePaginator;
}
