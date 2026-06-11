<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface BranchRepositoryInterface extends BaseRepositoryInterface
{
    public function getActiveBranches(): Collection;
    public function findByCode(string $code);
}
