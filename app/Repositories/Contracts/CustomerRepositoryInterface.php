<?php

namespace App\Repositories\Contracts;

interface CustomerRepositoryInterface extends BaseRepositoryInterface
{
    public function findByMobile(string $mobile);
    public function findByEmail(string $email);
}
