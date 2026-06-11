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
        Schema::create('rate_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_type_id')->constrained('lkp_parcel_types')->restrictOnDelete();
            $table->foreignUuid('zone_id')->constrained('zones')->restrictOnDelete();
            $table->decimal('weight_slab_min', 8, 2);
            $table->decimal('weight_slab_max', 8, 2);
            $table->decimal('rate', 15, 2);
            $table->timestamps();
            
            $table->index(['service_type_id', 'zone_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rate_cards');
    }
};
