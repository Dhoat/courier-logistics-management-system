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
        Schema::create('franchise_wallet_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->uuid('request_id')->unique(); // Idempotency
            $table->string('type', 30); // CREDIT, DEBIT, COMMISSION, SETTLEMENT, PENALTY, SECURITY_DEPOSIT, ADJUSTMENT, REVERSAL
            $table->decimal('amount', 15, 2);
            $table->decimal('closing_balance', 15, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('status', 30)->default('COMPLETED');
            $table->timestamp('processed_at')->useCurrent();
            $table->string('remarks')->nullable();
            $table->string('reference_type')->nullable(); // Polymorphic
            $table->uuid('reference_id')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('security_deposit_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('franchise_id')->constrained('franchises');
            $table->uuid('request_id')->unique(); // Idempotency
            $table->string('type', 30); // ADDITION, DEDUCTION, PENALTY_ADJUSTMENT, REVERSAL
            $table->decimal('amount', 15, 2);
            $table->decimal('closing_balance', 15, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('status', 30)->default('COMPLETED');
            $table->timestamp('processed_at')->useCurrent();
            $table->string('remarks')->nullable();
            $table->string('reference_type')->nullable();
            $table->uuid('reference_id')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_deposit_transactions');
        Schema::dropIfExists('franchise_wallet_transactions');
    }
};
