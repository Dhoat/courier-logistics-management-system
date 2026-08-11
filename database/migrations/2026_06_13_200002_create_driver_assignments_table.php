<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('driver_id')->constrained('users')->restrictOnDelete();
            
            // Polymorphic relation to the task: e.g. DeliveryRunSheet, PickupRequest, Shipment (for On-Demand)
            $table->uuidMorphs('assignable');
            
            $table->string('task_type', 50)->comment('DRS, PICKUP, ON_DEMAND');
            $table->string('status', 50)->default('ASSIGNED')->comment('ASSIGNED, IN_PROGRESS, COMPLETED, CANCELLED');
            $table->timestamp('assigned_at');
            $table->timestamp('completed_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['driver_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_assignments');
    }
};
