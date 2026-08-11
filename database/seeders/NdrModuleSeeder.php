<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NdrModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reasons = [
            ['code' => 'CUST_UNAVAILABLE', 'name' => 'Customer Not Available', 'description' => 'Customer was not available at the location'],
            ['code' => 'ADDR_NOT_FOUND', 'name' => 'Address Not Found', 'description' => 'Delivery address could not be located'],
            ['code' => 'REFUSED', 'name' => 'Refused to Accept', 'description' => 'Customer refused to accept the parcel'],
            ['code' => 'CONTACT_FAILED', 'name' => 'Consignee Unreachable', 'description' => 'Could not contact the consignee by phone'],
            ['code' => 'CLOSED', 'name' => 'Premises Closed', 'description' => 'Delivery location was closed'],
        ];

        foreach ($reasons as $reason) {
            DB::table('lkp_ndr_reasons')->updateOrInsert(
                ['code' => $reason['code']],
                [
                    'id' => Str::uuid()->toString(),
                    'name' => $reason['name'],
                    'description' => $reason['description'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // max_delivery_attempts setting
        $setting = DB::table('system_settings')->where('setting_key', 'max_delivery_attempts')->first();
        if (!$setting) {
            DB::table('system_settings')->insert([
                'id' => Str::uuid()->toString(),
                'setting_key' => 'max_delivery_attempts',
                'setting_value' => '3',
                'group' => 'Operations',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
