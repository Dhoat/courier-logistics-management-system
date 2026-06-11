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
        Schema::create('bags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('bag_number', 50)->unique();
            $table->string('seal_number', 50)->unique();
            $table->decimal('weight', 8, 2);
            $table->foreignUuid('source_hub_id')->constrained('hubs')->restrictOnDelete();
            $table->foreignUuid('destination_hub_id')->constrained('hubs')->restrictOnDelete();
            $table->foreignUuid('status_id')->constrained('lkp_statuses')->restrictOnDelete();
            $table->timestamps();
            
            $table->index(['source_hub_id', 'destination_hub_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bags');
    }
};
