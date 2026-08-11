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
        Schema::table('lkp_parcel_types', function (Blueprint $table) {
            $table->string('icon')->nullable();
            $table->json('insurance_rules')->nullable();
            $table->string('hsn_code')->nullable();
            $table->boolean('is_dangerous_goods')->default(false);
            $table->text('special_handling_instructions')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lkp_parcel_types', function (Blueprint $table) {
            $table->dropColumn([
                'icon',
                'insurance_rules',
                'hsn_code',
                'is_dangerous_goods',
                'special_handling_instructions'
            ]);
        });
    }
};
