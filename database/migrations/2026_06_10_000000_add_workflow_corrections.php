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
        // 1-3: Add assigned_driver_id and assigned_at to shipments
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignUuid('assigned_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
        });

        // 4. delivery_pods.shipment_id must be UNIQUE.
        Schema::table('delivery_pods', function (Blueprint $table) {
            $table->unique('shipment_id', 'uniq_delivery_pods_shipment');
        });

        // 5. invoice_items.shipment_id must be UNIQUE.
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->unique('shipment_id', 'uniq_invoice_items_shipment');
        });

        // 6. manifest_shipments.shipment_id must be UNIQUE.
        Schema::table('manifest_shipments', function (Blueprint $table) {
            $table->unique('shipment_id', 'uniq_manifest_shipments_shipment');
        });

        // 7. bag_shipments.shipment_id must be UNIQUE.
        Schema::table('bag_shipments', function (Blueprint $table) {
            $table->unique('shipment_id', 'uniq_bag_shipments_shipment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['assigned_driver_id']);
            $table->dropColumn(['assigned_driver_id', 'assigned_at']);
        });

        Schema::table('delivery_pods', function (Blueprint $table) {
            $table->dropUnique('uniq_delivery_pods_shipment');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropUnique('uniq_invoice_items_shipment');
        });

        Schema::table('manifest_shipments', function (Blueprint $table) {
            $table->dropUnique('uniq_manifest_shipments_shipment');
        });

        Schema::table('bag_shipments', function (Blueprint $table) {
            $table->dropUnique('uniq_bag_shipments_shipment');
        });
    }
};
