<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cod_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('settlement_number')->unique();
            $table->decimal('amount_collected', 10, 2)->default(0);
            $table->decimal('amount_payable', 10, 2)->default(0);
            $table->string('status')->default('PENDING'); // PENDING, PROCESSING, SETTLED, FAILED, CANCELLED
            $table->timestamp('settled_at')->nullable();
            
            // Currency
            $table->string('currency_code', 3)->default('INR');
            
            $table->timestamps();
        });

        Schema::create('cod_settlement_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('settlement_id')->constrained('cod_settlements')->cascadeOnDelete();
            $table->foreignUuid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->decimal('cod_amount', 10, 2);
            $table->decimal('charges', 10, 2)->default(0);
            $table->decimal('net_amount', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cod_settlement_items');
        Schema::dropIfExists('cod_settlements');
    }
};
