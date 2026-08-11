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
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignUuid('rate_card_id')->nullable()->constrained('rate_cards')->nullOnDelete();
            $table->decimal('calculated_freight', 15, 2)->default(0)->after('charges');
            $table->decimal('fuel_surcharge', 15, 2)->default(0)->after('calculated_freight');
            $table->decimal('cod_surcharge', 15, 2)->default(0)->after('fuel_surcharge');
            $table->decimal('total_charges', 15, 2)->default(0)->after('cod_surcharge');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['rate_card_id']);
            $table->dropColumn([
                'rate_card_id',
                'calculated_freight',
                'fuel_surcharge',
                'cod_surcharge',
                'total_charges'
            ]);
        });
    }
};
