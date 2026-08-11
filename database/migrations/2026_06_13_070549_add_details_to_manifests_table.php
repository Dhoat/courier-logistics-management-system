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
        Schema::table('manifests', function (Blueprint $table) {
            $table->string('transport_mode', 20)->default('ROAD');
            $table->string('vehicle_number')->nullable();
            $table->text('remarks')->nullable();
            $table->integer('shipment_count')->default(0);
            $table->decimal('total_weight', 10, 2)->default(0.00);
            $table->decimal('total_cod_amount', 10, 2)->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manifests', function (Blueprint $table) {
            $table->dropColumn([
                'transport_mode',
                'vehicle_number',
                'remarks',
                'shipment_count',
                'total_weight',
                'total_cod_amount',
            ]);
        });
    }
};
