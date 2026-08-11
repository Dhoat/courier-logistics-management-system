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
        $statuses = [
            ['code' => 'RTO_INITIATED', 'name' => 'RTO Initiated'],
            ['code' => 'RTO_BAGGED', 'name' => 'RTO Bagged'],
            ['code' => 'RTO_IN_TRANSIT', 'name' => 'RTO In Transit'],
            ['code' => 'RTO_AT_ORIGIN_BRANCH', 'name' => 'RTO At Origin Branch'],
            ['code' => 'RTO_OUT_FOR_DELIVERY', 'name' => 'RTO Out For Delivery'],
            ['code' => 'RTO_DELIVERED_TO_SENDER', 'name' => 'RTO Delivered To Sender'],
            ['code' => 'RTO_CANCELLED', 'name' => 'RTO Cancelled'],
        ];

        foreach ($statuses as $status) {
            if (!DB::table('lkp_statuses')->where('code', $status['code'])->exists()) {
                DB::table('lkp_statuses')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => 'SHIPMENT',
                    'code' => $status['code'],
                    'name' => $status['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $codes = [
            'RTO_INITIATED', 'RTO_BAGGED', 'RTO_IN_TRANSIT',
            'RTO_AT_ORIGIN_BRANCH', 'RTO_OUT_FOR_DELIVERY',
            'RTO_DELIVERED_TO_SENDER', 'RTO_CANCELLED'
        ];
        DB::table('lkp_statuses')->whereIn('code', $codes)->delete();
    }
};
