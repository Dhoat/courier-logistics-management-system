<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method'); // CASH, BANK_TRANSFER, UPI, CHEQUE, ONLINE
            $table->string('transaction_reference')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('paid_at');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Idempotency & Status
            $table->string('idempotency_key')->unique()->nullable();
            $table->string('status')->default('SUCCESS'); // PENDING, SUCCESS, FAILED, REVERSED
            
            // Reversal Audit
            $table->timestamp('reversed_at')->nullable();
            $table->foreignUuid('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reversal_reason')->nullable();
            
            // Currency
            $table->string('currency_code', 3)->default('INR');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
