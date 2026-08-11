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
        Schema::create('delivery_run_sheets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('drs_number', 50)->unique();
            $table->foreignUuid('driver_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('vehicle_number', 50)->nullable();
            
            // Operational Summary Metrics
            $table->unsignedInteger('total_shipments')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('undelivered_count')->default(0);
            $table->unsignedInteger('rto_count')->default(0);
            $table->unsignedInteger('pending_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for operational search performance
            $table->index('status');
            $table->index('driver_id');
            $table->index('branch_id');
            $table->index('drs_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_run_sheets');
    }
};
