<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('referrer_customer_id')->constrained('customers');
            $table->foreignUuid('referred_customer_id')->constrained('customers');
            $table->string('referral_code', 20);
            $table->decimal('reward_amount', 12, 2)->default(50.00);
            $table->string('status'); // PENDING, QUALIFIED, REWARDED, EXPIRED, CANCELLED
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();

            // One customer can be referred only once
            $table->unique('referred_customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
