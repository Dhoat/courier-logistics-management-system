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
            $table->dropUnique(['seal_number']);
            $table->string('seal_number', 50)->nullable()->change();
            $table->decimal('weight', 8, 2)->nullable()->change();
            $table->uuid('source_hub_id')->nullable()->change();
            $table->uuid('destination_hub_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bags', function (Blueprint $table) {
            $table->string('seal_number', 50)->unique()->nullable(false)->change();
            $table->decimal('weight', 8, 2)->nullable(false)->change();
            $table->uuid('source_hub_id')->nullable(false)->change();
            $table->uuid('destination_hub_id')->nullable(false)->change();
        });
    }
};
