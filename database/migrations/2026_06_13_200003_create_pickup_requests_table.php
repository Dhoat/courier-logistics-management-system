<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Link to the shipment being picked up
            $table->foreignUuid('shipment_id')->constrained('shipments')->restrictOnDelete();
            
            // Pickup details (could duplicate from shipment or have distinct ones, but we'll link to shipment sender)
            $table->string('status', 50)->default('PENDING')->comment('PENDING, ASSIGNED, IN_PROGRESS, COMPLETED, FAILED, CANCELLED');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['shipment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_requests');
    }
};
