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
        Schema::create('rate_card_surcharges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rate_card_id')->constrained('rate_cards')->cascadeOnDelete();
            
            $table->string('type', 50)->comment('e.g., FUEL, COD, HANDLING');
            $table->string('value_type', 20)->comment('PERCENTAGE, FLAT');
            $table->decimal('value', 15, 2);
            
            $table->decimal('min_charge', 15, 2)->nullable()->comment('Minimum value for percentage surcharges');
            $table->decimal('max_charge', 15, 2)->nullable()->comment('Maximum limit for percentage surcharges');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rate_card_surcharges');
    }
};
