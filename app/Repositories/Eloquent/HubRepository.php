<?php

namespace App\Repositories\Eloquent;

use App\Models\Hub;
use App\Repositories\Contracts\HubRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class HubRepository extends BaseRepository implements HubRepositoryInterface
{
    public function __construct(Hub $model)
    {
        parent::__construct($model);
    }

    public function getActiveHubs(): Collection
    {
        return $this->model->whereHas('status', function ($query) {
            $query->where('code', 'ACTIVE');
        })->get();
    }

    public function findByCode(string $code)
    {
        return $this->model->where('code', $code)->first();
    }
}
