<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Users Table Indexes
        Schema::table('users', function (Blueprint $table) {
            $table->index('branch_id');
            $table->index('hub_id');
        });

        // Shipments Table Indexes
        Schema::table('shipments', function (Blueprint $table) {
            $table->index('awb_number');
            $table->index('status_id');
            $table->index('origin_branch_id');
            $table->index('destination_branch_id');
        });

        // Tracking Histories Table Indexes
        Schema::table('tracking_histories', function (Blueprint $table) {
            $table->index('shipment_id');
            $table->index('status_id');
            $table->index('updated_by');
        });

        // Manifests & Bags
        Schema::table('manifest_shipments', function (Blueprint $table) {
            $table->index('manifest_id');
            $table->index('shipment_id');
        });

        Schema::table('bag_shipments', function (Blueprint $table) {
            $table->index('bag_id');
            $table->index('shipment_id');
        });

        // Invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('invoice_number');
        });
        
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->index('invoice_id');
            $table->index('shipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Dropping indexes is usually not required for standard rollback unless specifically wiping tables
    }
};
