<?php

namespace App\Repositories\Eloquent;

use App\Models\Bag;
use App\Repositories\Contracts\BagRepositoryInterface;

class BagRepository extends BaseRepository implements BagRepositoryInterface
{
    public function __construct(Bag $model)
    {
        parent::__construct($model);
    }

    public function findByBagNumber(string $bagNumber)
    {
        return $this->model->where('bag_number', $bagNumber)->first();
    }

    public function findBySealNumber(string $sealNumber)
    {
        return $this->model->where('seal_number', $sealNumber)->first();
    }
}
