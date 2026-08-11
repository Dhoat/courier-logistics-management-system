<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->unique()->constrained('customers')->cascadeOnDelete();
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('frozen_balance', 12, 2)->default(0);
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->string('type'); // CREDIT, DEBIT, FREEZE, UNFREEZE, REFUND, REVERSAL, REFERRAL_REWARD, COD_SETTLEMENT, ADJUSTMENT, PENALTY
            $table->decimal('amount', 12, 2);
            $table->decimal('closing_balance', 12, 2);
            $table->nullableUuidMorphs('reference');
            $table->string('remarks')->nullable();
            $table->string('request_id')->unique(); // Prevent duplicate transactions/webhook retries
            $table->uuid('created_by')->nullable(); // Can be system or user
            $table->json('metadata')->nullable(); // gateway, device_id, app_version, ip_address
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
