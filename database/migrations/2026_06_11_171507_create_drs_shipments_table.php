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
        Schema::create('drs_shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('delivery_run_sheet_id')->constrained('delivery_run_sheets')->cascadeOnDelete();
            $table->foreignUuid('shipment_id')->constrained('shipments')->restrictOnDelete();
            $table->integer('sequence_number')->default(0);
            $table->timestamps();
            
            // Unique constraint to prevent duplicate shipment assignment within the same DRS
            $table->unique(['delivery_run_sheet_id', 'shipment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drs_shipments');
    }
};
