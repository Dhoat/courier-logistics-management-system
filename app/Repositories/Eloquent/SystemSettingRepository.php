<?php

namespace App\Repositories\Eloquent;

use App\Models\SystemSetting;
use App\Repositories\Contracts\SystemSettingRepositoryInterface;

class SystemSettingRepository extends BaseRepository implements SystemSettingRepositoryInterface
{
    public function __construct(SystemSetting $model)
    {
        parent::__construct($model);
    }

    public function getByKey(string $key)
    {
        return $this->model->where('setting_key', $key)->first();
    }

    public function getByGroup(string $group)
    {
        return $this->model->where('group', $group)->get();
    }
}
