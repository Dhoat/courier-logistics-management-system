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
        Schema::table('bags', function (Blueprint $table) {
            $table->nullableUuidMorphs('source');
            $table->nullableUuidMorphs('destination');
            $table->integer('shipment_count')->default(0);
            $table->decimal('total_weight', 10, 2)->default(0);
            $table->decimal('total_cod_amount', 10, 2)->default(0);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bags', function (Blueprint $table) {
            $table->dropMorphs('source');
            $table->dropMorphs('destination');
            $table->dropColumn(['shipment_count', 'total_weight', 'total_cod_amount']);
            $table->dropForeign(['created_by']);
            $table->dropColumn('created_by');
        });
    }
};
