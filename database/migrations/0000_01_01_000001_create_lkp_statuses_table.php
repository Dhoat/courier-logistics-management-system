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
        Schema::create('lkp_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 50)->index()->comment('e.g., SHIPMENT, BRANCH, INVOICE');
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();
            
            // Indexing for faster lookups based on type and code
            $table->index(['type', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lkp_statuses');
    }
};
