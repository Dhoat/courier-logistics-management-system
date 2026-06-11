<?php

namespace App\Services;

use App\Repositories\Contracts\SystemSettingRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemSettingService
{
    protected SystemSettingRepositoryInterface $settingRepository;

    public function __construct(SystemSettingRepositoryInterface $settingRepository)
    {
        $this->settingRepository = $settingRepository;
    }

    /**
     * Reads a setting from the database, utilizing caching for fast repeated access.
     */
    public function getSetting(string $key, $default = null)
    {
        return Cache::rememberForever("settings.{$key}", function () use ($key, $default) {
            $setting = $this->settingRepository->getByKey($key);
            return $setting ? $setting->setting_value : $default;
        });
    }

    /**
     * Updates an existing setting or creates it if missing, then invalidates the cache.
     */
    public function updateSetting(string $key, string $value): bool
    {
        return DB::transaction(function () use ($key, $value) {
            $setting = $this->settingRepository->getByKey($key);
            
            if ($setting) {
                $this->settingRepository->update($setting->id, ['setting_value' => $value]);
            } else {
                $this->settingRepository->create([
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'group' => 'General'
                ]);
            }

            // Invalidate the old cached value
            Cache::forget("settings.{$key}");

            return true;
        });
    }

    /**
     * Reads an entire group of settings efficiently.
     */
    public function getSettingsByGroup(string $group)
    {
        return Cache::remember("settings.group.{$group}", 3600, function () use ($group) {
            return $this->settingRepository->getByGroup($group);
        });
    }
}
