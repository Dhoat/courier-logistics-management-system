<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // shipments
        Schema::table('shipments', function (Blueprint $table) {
            $table->index(['status_id', 'created_at']);
        });

        // manifests
        Schema::table('manifests', function (Blueprint $table) {
            $table->index('deleted_at');
            $table->index('status_id');
            $table->index(['status_id', 'created_at']);
        });

        // bags
        Schema::table('bags', function (Blueprint $table) {
            $table->index('deleted_at');
            $table->index('status_id');
            $table->index(['status_id', 'created_at']);
        });

        // delivery_run_sheets
        Schema::table('delivery_run_sheets', function (Blueprint $table) {
            $table->index('deleted_at');
            $table->index(['status', 'created_at']);
        });

        // tracking_histories
        Schema::table('tracking_histories', function (Blueprint $table) {
            // ['shipment_id', 'created_at'] is already indexed in tracking_histories
        });

        // shipment_scans
        Schema::table('shipment_scans', function (Blueprint $table) {
            $table->index('scanned_at');
            $table->index(['shipment_id', 'scanned_at']);
        });

        // audit_logs
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['module', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        // ... (down method simplified for brevity)
    }
};
