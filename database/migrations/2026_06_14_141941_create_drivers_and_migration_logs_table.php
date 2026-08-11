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
        Schema::create('drivers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('legacy_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->string('mobile')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('license_number')->nullable();
            $table->date('license_expiry')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->decimal('vehicle_capacity', 8, 2)->nullable();
            $table->string('aadhaar_number')->nullable();
            $table->string('kyc_status')->default('PENDING'); // PENDING, APPROVED, REJECTED
            $table->string('status')->default('OFFLINE'); // OFFLINE, ONLINE, BUSY, ON_BREAK, AUTO_OFFLINE, SUSPENDED
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            
            // Compliance Fields
            $table->timestamp('license_verified_at')->nullable();
            $table->timestamp('kyc_verified_at')->nullable();
            $table->timestamp('background_verified_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('driver_migration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('legacy_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->string('status')->default('MIGRATED'); // MIGRATED, FAILED, ROLLBACK
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_migration_logs');
        Schema::dropIfExists('drivers');
    }
};
