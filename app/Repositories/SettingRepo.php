<?php

namespace App\Repositories;


use App\Models\Setting;
use App\Services\CacheService;

class SettingRepo
{
    public function update($type, $desc)
    {
        $setting = Setting::updateOrCreate(['type' => $type], ['description' => $desc]);
        app(CacheService::class)->forgetSettings();
        return $setting;
    }

    public function getSetting($type)
    {
        return Setting::where('type', $type)->get();
    }

    public function all()
    {
        return app(CacheService::class)->getSettingsCollection();
    }
}