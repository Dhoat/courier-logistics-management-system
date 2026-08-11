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
        // Placeholders for Future DTDC-style Franchise Finance Compatibility
        Schema::create('franchises', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('franchise_wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('franchise_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->decimal('amount', 15, 2);
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('franchise_commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->decimal('commission_amount', 15, 2);
            $table->string('reference_type');
            $table->uuid('reference_id');
            $table->timestamps();
        });

        Schema::create('security_deposits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->decimal('amount', 15, 2);
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_deposits');
        Schema::dropIfExists('franchise_commissions');
        Schema::dropIfExists('franchise_settlements');
        Schema::dropIfExists('franchise_wallets');
        Schema::dropIfExists('franchises');
    }
};
