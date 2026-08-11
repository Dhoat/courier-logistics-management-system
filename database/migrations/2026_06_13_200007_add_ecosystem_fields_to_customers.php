<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('customer_type')->default('NORMAL')->after('id');
            $table->string('referral_code', 20)->nullable()->unique()->after('gst_number');
            $table->uuid('referred_by_customer_id')->nullable()->after('referral_code');
            $table->string('referral_source')->nullable()->after('referred_by_customer_id');

            // Optionally, we can add a foreign key if we want strict DB constraints, but since it references the same table:
            // $table->foreign('referred_by_customer_id')->references('id')->on('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['customer_type', 'referral_code', 'referred_by_customer_id', 'referral_source']);
        });
    }
};
