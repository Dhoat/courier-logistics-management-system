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
        Schema::create('shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('awb_number', 50)->unique();
            $table->date('shipment_date');
            
            // Sender Information
            $table->foreignUuid('sender_id')->constrained('customers')->restrictOnDelete();
            
            // Receiver Information
            $table->string('receiver_name', 100);
            $table->string('receiver_phone', 20);
            $table->text('receiver_address');
            
            // Routing Information
            $table->foreignUuid('origin_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignUuid('destination_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignUuid('origin_hub_id')->constrained('hubs')->restrictOnDelete();
            $table->foreignUuid('destination_hub_id')->constrained('hubs')->restrictOnDelete();
            
            // Parcel Details
            $table->foreignUuid('parcel_type_id')->constrained('lkp_parcel_types')->restrictOnDelete();
            $table->decimal('weight', 8, 2);
            $table->string('dimensions', 50)->nullable()->comment('L x W x H');
            
            // Financials
            $table->decimal('charges', 15, 2)->default(0);
            
            // Status
            $table->foreignUuid('status_id')->constrained('lkp_statuses')->restrictOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexing for high-frequency lookups
            $table->index('shipment_date');
            $table->index('receiver_phone');
            $table->index(['sender_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
