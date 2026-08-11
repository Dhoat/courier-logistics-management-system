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
            $table->string('delivery_otp_hash')->nullable();
            $table->timestamp('otp_generated_at')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->timestamp('otp_verified_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('delivery_latitude', 10, 8)->nullable();
            $table->decimal('delivery_longitude', 11, 8)->nullable();
            $table->decimal('gps_accuracy', 8, 2)->nullable();
            $table->string('delivery_proof_type')->nullable();
            $table->timestamp('pod_generated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_otp_hash',
                'otp_generated_at',
                'otp_expires_at',
                'otp_verified_at',
                'delivered_at',
                'signature_path',
                'photo_path',
                'delivery_latitude',
                'delivery_longitude',
                'gps_accuracy',
                'delivery_proof_type',
                'pod_generated_at',
            ]);
        });
    }
};
