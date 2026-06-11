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
        Schema::create('manifests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('manifest_number', 50)->unique();
            $table->string('source_type', 50)->comment('BRANCH, HUB');
            $table->uuid('source_id');
            $table->string('destination_type', 50)->comment('BRANCH, HUB');
            $table->uuid('destination_id');
            $table->foreignUuid('status_id')->constrained('lkp_statuses')->restrictOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            // Indexes
            $table->index(['source_type', 'source_id']);
            $table->index(['destination_type', 'destination_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manifests');
    }
};
