<?php

namespace App\Repositories\Contracts;

interface SystemSettingRepositoryInterface extends BaseRepositoryInterface
{
    public function getByKey(string $key);
    public function getByGroup(string $group);
}
