<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $settings = [
            ['setting_key' => 'pod_require_otp', 'setting_value' => 'true', 'group' => 'Operations'],
            ['setting_key' => 'pod_require_signature', 'setting_value' => 'false', 'group' => 'Operations'],
            ['setting_key' => 'pod_require_photo', 'setting_value' => 'false', 'group' => 'Operations'],
            ['setting_key' => 'pod_otp_expiry_minutes', 'setting_value' => '10', 'group' => 'Operations'],
        ];

        foreach ($settings as $setting) {
            DB::table('system_settings')->insert([
                'id' => (string) Str::uuid(),
                'setting_key' => $setting['setting_key'],
                'setting_value' => $setting['setting_value'],
                'group' => $setting['group'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('system_settings')->whereIn('setting_key', [
            'pod_require_otp',
            'pod_require_signature',
            'pod_require_photo',
            'pod_otp_expiry_minutes',
        ])->delete();
    }
};
