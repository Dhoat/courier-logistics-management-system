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
        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_id')->index();
            $table->uuid('user_id')->nullable()->index(); // Can be customer or driver
            $table->string('device_id')->nullable()->index();
            $table->string('endpoint');
            $table->string('method', 10);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->integer('status_code')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('driver_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('trip_id')->nullable(); // Assuming future trips table or existing
            $table->foreignUuid('shipment_id')->nullable(); // Associated shipment
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->decimal('speed', 8, 2)->nullable();
            $table->decimal('heading', 8, 2)->nullable();
            $table->decimal('altitude', 8, 2)->nullable();
            $table->integer('battery_level')->nullable();
            $table->boolean('is_mock_location')->default(false);
            $table->timestamp('captured_at');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type'); // SMS, PUSH, WHATSAPP, EMAIL
            $table->uuid('recipient_id')->nullable();
            $table->string('recipient_type')->nullable(); // Customer, User
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, SENT, FAILED
            $table->text('error_message')->nullable();
            $table->string('provider')->nullable(); // FCM, OneSignal, Twilio
            $table->string('provider_message_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('driver_locations');
        Schema::dropIfExists('api_request_logs');
    }
};
