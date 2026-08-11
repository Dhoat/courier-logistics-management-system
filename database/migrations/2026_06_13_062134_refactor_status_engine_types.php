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
        Schema::table('lkp_statuses', function (Blueprint $table) {
            if (!Schema::hasColumn('lkp_statuses', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('description');
            }
            if (!Schema::hasColumn('lkp_statuses', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('sort_order');
            }
        });

        $matrix = [
            'SHIPMENT_STATUS' => [
                'BOOKED' => 'Booked',
                'MANIFESTED' => 'Manifested',
                'BAGGED' => 'Bagged',
                'IN_TRANSIT' => 'In Transit',
                'ARRIVED_AT_DESTINATION' => 'Arrived At Destination',
                'OOD' => 'Out For Delivery',
                'DELIVERED' => 'Delivered',
                'NDR' => 'Non-Delivery Report',
                'RTO_INITIATED' => 'RTO Initiated'
            ],
            'MANIFEST_STATUS' => [
                'DRAFT' => 'Draft',
                'SEALED' => 'Sealed',
                'DISPATCHED' => 'Dispatched',
                'RECEIVED' => 'Received'
            ],
            'BAG_STATUS' => [
                'OPEN' => 'Open',
                'SEALED' => 'Sealed',
                'DISPATCHED' => 'Dispatched',
                'RECEIVED' => 'Received'
            ],
            'DRS_STATUS' => [
                'CREATED' => 'Created',
                'DISPATCHED' => 'Dispatched',
                'CLOSED' => 'Closed'
            ],
            'NDR_STATUS' => [
                'OPEN' => 'Open',
                'RESOLVED' => 'Resolved',
                'RTO_CONVERTED' => 'RTO Converted'
            ],
            'RTO_STATUS' => [
                'INITIATED' => 'Initiated',
                'IN_TRANSIT' => 'In Transit',
                'DELIVERED_TO_SENDER' => 'Delivered To Sender'
            ],
            'FINANCE_STATUS' => [
                'DRAFT' => 'Draft',
                'GENERATED' => 'Generated',
                'PARTIALLY_PAID' => 'Partially Paid',
                'PAID' => 'Paid',
                'OVERDUE' => 'Overdue',
                'CANCELLED' => 'Cancelled'
            ],
            'PAYMENT_STATUS' => [
                'PENDING' => 'Pending',
                'SUCCESS' => 'Success',
                'FAILED' => 'Failed',
                'REVERSED' => 'Reversed'
            ],
            'COD_SETTLEMENT_STATUS' => [
                'GENERATED' => 'Generated',
                'SETTLED' => 'Settled',
                'CANCELLED' => 'Cancelled'
            ],
            'HUB_STATUS' => [
                'ACTIVE' => 'Active',
                'INACTIVE' => 'Inactive',
                'UNDER_MAINTENANCE' => 'Under Maintenance',
                'CLOSED' => 'Closed'
            ],
            'BRANCH_STATUS' => [
                'ACTIVE' => 'Active',
                'INACTIVE' => 'Inactive'
            ],
            'USER_STATUS' => [
                'ACTIVE' => 'Active',
                'INACTIVE' => 'Inactive',
                'BLOCKED' => 'Blocked'
            ],
            'DRIVER_STATUS' => [
                'ACTIVE' => 'Active',
                'INACTIVE' => 'Inactive',
                'ON_LEAVE' => 'On Leave'
            ]
        ];

        foreach ($matrix as $type => $statuses) {
            foreach ($statuses as $code => $name) {
                // Check if status code exists for this type
                $existing = DB::table('lkp_statuses')->where('code', $code)->where('type', $type)->first();
                
                if ($existing) {
                    // Update its name
                    DB::table('lkp_statuses')->where('code', $code)->where('type', $type)->update([
                        'name' => $name
                    ]);
                } else {
                    // Insert missing
                    DB::table('lkp_statuses')->insert([
                        'id' => (string) Str::uuid(),
                        'type' => $type,
                        'code' => $code,
                        'name' => $name,
                        'sort_order' => 0,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lkp_statuses', function (Blueprint $table) {
            $table->dropColumn(['sort_order', 'is_active']);
        });
    }
};
