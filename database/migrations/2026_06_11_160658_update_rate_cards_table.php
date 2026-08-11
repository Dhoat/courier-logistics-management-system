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
        // Step 1: Drop old foreign keys first
        Schema::table('rate_cards', function (Blueprint $table) {
            $table->dropForeign(['service_type_id']);
            $table->dropForeign(['zone_id']);
        });

        // Step 2: Modify table
        Schema::table('rate_cards', function (Blueprint $table) {
            // New columns
            $table->foreignUuid('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();

            $table->foreignUuid('origin_zone_id')
                ->nullable()
                ->constrained('zones')
                ->restrictOnDelete();

            $table->foreignUuid('destination_zone_id')
                ->nullable()
                ->constrained('zones')
                ->restrictOnDelete();

            $table->decimal('base_rate', 15, 2)->default(0);
            $table->decimal('additional_weight_rate', 15, 2)->default(0);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);

            // Remove old index
            $table->dropIndex(['service_type_id', 'zone_id']);

            // Remove old columns
            $table->dropColumn(['zone_id', 'rate']);
        });

        // Step 3: Point service_type_id to new service types table
        Schema::table('rate_cards', function (Blueprint $table) {
            $table->foreign('service_type_id')
                ->references('id')
                ->on('lkp_service_types')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rate_cards', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['origin_zone_id']);
            $table->dropForeign(['destination_zone_id']);
            $table->dropForeign(['service_type_id']);

            $table->dropColumn([
                'customer_id',
                'origin_zone_id',
                'destination_zone_id',
                'base_rate',
                'additional_weight_rate',
                'effective_from',
                'effective_to',
                'is_active',
            ]);

            $table->foreignUuid('zone_id')
                ->nullable()
                ->constrained('zones')
                ->restrictOnDelete();

            $table->foreign('service_type_id')
                ->references('id')
                ->on('lkp_parcel_types')
                ->restrictOnDelete();
        });
    }
};