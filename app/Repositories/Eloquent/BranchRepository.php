<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class BranchRepository extends BaseRepository implements BranchRepositoryInterface
{
    public function __construct(Branch $model)
    {
        parent::__construct($model);
    }

    public function getActiveBranches(): Collection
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
