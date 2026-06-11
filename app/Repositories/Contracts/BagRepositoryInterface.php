<?php

namespace App\Repositories\Contracts;

interface BagRepositoryInterface extends BaseRepositoryInterface
{
    public function findByBagNumber(string $bagNumber);
    public function findBySealNumber(string $sealNumber);
}
