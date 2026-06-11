<?php

namespace App\Repositories\Eloquent;

use App\Models\Manifest;
use App\Repositories\Contracts\ManifestRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ManifestRepository extends BaseRepository implements ManifestRepositoryInterface
{
    public function __construct(Manifest $model)
    {
        parent::__construct($model);
    }

    public function findByManifestNumber(string $manifestNumber)
    {
        return $this->model->where('manifest_number', $manifestNumber)->first();
    }

    public function getManifestsBySource(string $sourceType, string $sourceId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('source_type', $sourceType)
                           ->where('source_id', $sourceId)
                           ->orderBy('created_at', 'desc')
                           ->paginate($perPage);
    }
}
