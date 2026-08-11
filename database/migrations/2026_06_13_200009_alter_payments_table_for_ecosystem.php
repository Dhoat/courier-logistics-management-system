<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignUuid('invoice_id')->nullable()->change();
            $table->timestamp('paid_at')->nullable()->change();
            
            if (!Schema::hasColumn('payments', 'customer_id')) {
                $table->foreignUuid('customer_id')->nullable()->constrained('customers');
            }
            if (!Schema::hasColumn('payments', 'payable_type')) {
                $table->nullableUuidMorphs('payable'); 
            }
            if (!Schema::hasColumn('payments', 'currency')) {
                $table->string('currency', 3)->default('INR');
            }
            if (!Schema::hasColumn('payments', 'request_id')) {
                $table->string('request_id')->nullable()->unique();
            }
            if (!Schema::hasColumn('payments', 'gateway_transaction_id')) {
                $table->string('gateway_transaction_id')->nullable();
            }
            if (!Schema::hasColumn('payments', 'metadata')) {
                $table->json('metadata')->nullable();
            }
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('refund_destination'); // WALLET, ORIGINAL_GATEWAY
            $table->string('gateway_refund_id')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, APPROVED, REJECTED, PROCESSED, FAILED
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'payable_type', 'payable_id', 'gateway_transaction_id', 'metadata']);
            $table->renameColumn('currency', 'currency_code');
            $table->renameColumn('request_id', 'idempotency_key');
        });
    }
};
