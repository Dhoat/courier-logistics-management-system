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
        Schema::create('driver_heartbeats_archive', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->integer('battery_level')->nullable();
            $table->string('network_type')->nullable(); // WIFI, 4G, 5G
            $table->string('app_version')->nullable();
            $table->string('device_id')->nullable();
            $table->timestamp('captured_at');
            $table->timestamp('archived_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_heartbeats_archive');
    }
};
