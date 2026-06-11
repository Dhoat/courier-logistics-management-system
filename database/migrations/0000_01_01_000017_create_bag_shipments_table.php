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
        Schema::create('bag_shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('bag_id')->constrained('bags')->cascadeOnDelete();
            $table->foreignUuid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->timestamps();
            
            // Ensure no duplicate shipment in the same bag
            $table->unique(['bag_id', 'shipment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bag_shipments');
    }
};
