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
        Schema::table('shipments', function (Blueprint $table) {
            $table->uuid('parent_shipment_id')->nullable()->index();
            $table->foreign('parent_shipment_id')->references('id')->on('shipments')->nullOnDelete();
            $table->boolean('is_rto')->default(false);
            $table->decimal('rto_charge', 10, 2)->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['parent_shipment_id']);
            $table->dropIndex(['parent_shipment_id']);
            $table->dropColumn(['parent_shipment_id', 'is_rto', 'rto_charge']);
        });
    }
};
