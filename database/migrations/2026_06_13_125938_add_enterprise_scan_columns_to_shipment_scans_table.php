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
        Schema::table('shipment_scans', function (Blueprint $table) {
            $table->foreignUuid('bag_id')->nullable()->constrained('bags')->nullOnDelete();
            $table->dateTime('scanned_at')->nullable();
            $table->text('device_info')->nullable();
            $table->string('request_id')->nullable()->unique();
            $table->string('location_type', 50)->nullable()->change();
            $table->uuid('location_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_scans', function (Blueprint $table) {
            $table->dropForeign(['bag_id']);
            $table->dropColumn(['bag_id', 'scanned_at', 'device_info', 'request_id']);
        });
    }
};
