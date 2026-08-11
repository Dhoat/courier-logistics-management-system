<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $statuses = [
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'DRAFT', 'name' => 'Draft', 'description' => 'Invoice created but not finalized'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'GENERATED', 'name' => 'Generated', 'description' => 'Invoice generated and finalized'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'PARTIALLY_PAID', 'name' => 'Partially Paid', 'description' => 'Invoice partially paid'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'OVERDUE', 'name' => 'Overdue', 'description' => 'Invoice payment is overdue'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'CANCELLED', 'name' => 'Cancelled', 'description' => 'Invoice cancelled'],
        ];

        foreach ($statuses as $status) {
            if (!DB::table('lkp_statuses')->where('code', $status['code'])->where('type', $status['type'])->exists()) {
                DB::table('lkp_statuses')->insert($status);
            }
        }

        $settings = [
            ['id' => (string) Str::uuid(), 'setting_key' => 'gst_percentage', 'setting_value' => '18.00', 'group' => 'Finance', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'setting_key' => 'default_payment_due_days', 'setting_value' => '15', 'group' => 'Finance', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'setting_key' => 'customer_credit_limit_enabled', 'setting_value' => 'true', 'group' => 'Finance', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'setting_key' => 'default_customer_credit_limit', 'setting_value' => '50000.00', 'group' => 'Finance', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'setting_key' => 'cod_settlement_cycle_days', 'setting_value' => '7', 'group' => 'Finance', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('system_settings')->insert($settings);
    }

    public function down(): void
    {
        DB::table('lkp_statuses')->where('type', 'FINANCE')->whereIn('code', ['DRAFT', 'GENERATED', 'PARTIALLY_PAID', 'OVERDUE', 'CANCELLED'])->delete();
        
        DB::table('system_settings')->whereIn('setting_key', [
            'gst_percentage', 'default_payment_due_days', 'customer_credit_limit_enabled', 
            'default_customer_credit_limit', 'cod_settlement_cycle_days'
        ])->delete();
    }
};
