<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('system_settings')->insert([
            [
                'id' => (string) Str::uuid(),
                'setting_key' => 'max_active_rto_per_shipment',
                'setting_value' => '1',
                'group' => 'Operations',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'setting_key' => 'rto_charge_fallback_percentage',
                'setting_value' => '100',
                'group' => 'Billing',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('system_settings')->whereIn('setting_key', [
            'max_active_rto_per_shipment',
            'rto_charge_fallback_percentage'
        ])->delete();
    }
};
