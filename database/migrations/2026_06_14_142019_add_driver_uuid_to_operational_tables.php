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
        Schema::table('driver_assignments', function (Blueprint $table) {
            $table->foreignUuid('driver_uuid')->nullable()->constrained('drivers')->nullOnDelete();
        });

        Schema::table('delivery_run_sheets', function (Blueprint $table) {
            $table->foreignUuid('driver_uuid')->nullable()->constrained('drivers')->nullOnDelete();
        });

        Schema::table('driver_devices', function (Blueprint $table) {
            $table->foreignUuid('driver_uuid')->nullable()->constrained('drivers')->nullOnDelete();
            // Drop the old NOT NULL constraint on driver_id to allow new driver objects to exist without old user IDs during Phase 11
            $table->uuid('driver_id')->nullable()->change();
        });

        Schema::table('driver_locations', function (Blueprint $table) {
            $table->foreignUuid('driver_uuid')->nullable()->constrained('drivers')->nullOnDelete();
            // Drop old NOT NULL constraint
            $table->uuid('driver_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('driver_locations', function (Blueprint $table) {
            $table->dropForeign(['driver_uuid']);
            $table->dropColumn('driver_uuid');
            $table->uuid('driver_id')->nullable(false)->change();
        });

        Schema::table('driver_devices', function (Blueprint $table) {
            $table->dropForeign(['driver_uuid']);
            $table->dropColumn('driver_uuid');
            $table->uuid('driver_id')->nullable(false)->change();
        });

        Schema::table('delivery_run_sheets', function (Blueprint $table) {
            $table->dropForeign(['driver_uuid']);
            $table->dropColumn('driver_uuid');
        });

        Schema::table('driver_assignments', function (Blueprint $table) {
            $table->dropForeign(['driver_uuid']);
            $table->dropColumn('driver_uuid');
        });
    }
};
