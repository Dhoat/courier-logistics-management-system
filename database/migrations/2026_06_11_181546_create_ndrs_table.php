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
        Schema::create('ndrs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            $table->foreignUuid('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('delivery_run_sheet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('reason_id')->nullable()->constrained('lkp_ndr_reasons')->nullOnDelete();
            
            $table->text('remarks')->nullable();
            $table->string('status');
            
            $table->string('action_taken')->nullable();
            $table->text('action_remarks')->nullable();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Customer Visibility Fields
            $table->boolean('customer_visible')->default(false);
            $table->text('customer_visible_remarks')->nullable();
            
            // Reason Snapshot
            $table->string('reason_code_snapshot')->nullable();
            $table->string('reason_name_snapshot')->nullable();
            
            // Attempt Override Audit Trail
            $table->boolean('override_attempt_limit')->default(false);
            $table->text('override_reason')->nullable();
            $table->foreignUuid('override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('override_at')->nullable();
            
            // RTO Conversion Audit Trail
            $table->timestamp('converted_to_rto_at')->nullable();
            $table->foreignUuid('converted_to_rto_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rto_reason')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ndrs');
    }
};
