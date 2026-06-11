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
        Schema::create('branches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->foreignUuid('city_id')->constrained('cities')->restrictOnDelete();
            $table->text('address');
            $table->string('contact_number', 50);
            $table->foreignUuid('status_id')->constrained('lkp_statuses')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexing for faster lookups
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
