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
        Schema::create('shipment_scans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('scan_type', 50)->comment('e.g., RECEIVE, DISPATCH, TRANSIT, DELIVERY');
            $table->foreignUuid('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('location_type', 50)->comment('BRANCH, HUB');
            $table->uuid('location_id');
            $table->text('remarks')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index(['shipment_id', 'scan_type']);
            $table->index(['location_type', 'location_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_scans');
    }
};
