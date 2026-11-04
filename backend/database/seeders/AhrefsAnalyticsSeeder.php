<?php

namespace Database\Seeders;

use Botble\Base\Supports\BaseSeeder;
use Botble\RealEstate\Models\WeconstructionGeneralSetting;
use Botble\Setting\Models\Setting as SettingModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AhrefsAnalyticsSeeder extends BaseSeeder
{
    public function run(): void
    {
        $defaultKey = '1inyAPLurw5U9kqE9BIvuQ';
        $defaultSrc = 'https://analytics.ahrefs.com/analytics.js';
        $defaultScript = '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>';

        // 1. Sync into Botble settings table
        $settingsToSave = [
            'ahrefs_analytics_key' => $defaultKey,
            'ahrefs_analytics_enabled' => '1',
            'ahrefs_analytics_src' => $defaultSrc,
            'ahrefs_custom_script' => $defaultScript,
            'weconstruction_ahrefs_analytics_key' => $defaultKey,
            'weconstruction_ahrefs_analytics_enabled' => '1',
            'weconstruction_ahrefs_analytics_src' => $defaultSrc,
            'weconstruction_ahrefs_custom_script' => $defaultScript,
        ];

        foreach ($settingsToSave as $k => $v) {
            SettingModel::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        // 2. Sync into weconstruction_general_settings table
        if (Schema::hasTable('weconstruction_general_settings')) {
            $record = DB::table('weconstruction_general_settings')->first();
            $data = [
                'ahrefs_analytics_key' => $defaultKey,
                'ahrefs_analytics_enabled' => true,
                'ahrefs_analytics_src' => $defaultSrc,
                'ahrefs_custom_script' => $defaultScript,
                'updated_at' => now(),
            ];

            if ($record) {
                DB::table('weconstruction_general_settings')
                    ->where('id', $record->id)
                    ->update($data);
            } else {
                $defaults = WeconstructionGeneralSetting::defaultSettings();
                $defaults['created_at'] = now();
                $defaults['updated_at'] = now();
                DB::table('weconstruction_general_settings')->insert($defaults);
            }
        }
    }
}

