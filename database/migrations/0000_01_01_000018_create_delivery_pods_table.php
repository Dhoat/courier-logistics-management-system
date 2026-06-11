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
        Schema::create('delivery_pods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('receiver_name', 100);
            $table->string('receiver_signature_path', 255)->nullable();
            $table->string('receiver_photo_path', 255)->nullable();
            $table->string('pod_image_path', 255)->nullable();
            $table->text('delivery_remarks')->nullable();
            $table->foreignUuid('delivered_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            
            // 1:1 relationship with shipment usually, so index it uniquely
            $table->unique('shipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_pods');
    }
};
