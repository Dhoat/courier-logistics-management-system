<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface HubRepositoryInterface extends BaseRepositoryInterface
{
    public function getActiveHubs(): Collection;
    public function findByCode(string $code);
}
