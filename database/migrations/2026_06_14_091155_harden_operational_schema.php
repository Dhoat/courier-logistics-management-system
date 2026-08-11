<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Soft Deletes on Operational Entities
        $tablesWithSoftDeletes = [
            'shipments', 'delivery_run_sheets', 'pickup_requests',
            'payments', 'wallets', 'driver_assignments'
        ];

        foreach ($tablesWithSoftDeletes as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // 2. Enterprise Idempotency (request_id)
        $idempotencyTables = [
            'payments', 'wallet_transactions', 'refunds', 'cod_settlements', 'referrals'
        ];

        foreach ($idempotencyTables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'request_id')) {
                // Add as nullable first
                Schema::table($tableName, function (Blueprint $table) {
                    $table->uuid('request_id')->nullable();
                });

                // Backfill
                $records = DB::table($tableName)->get();
                foreach ($records as $record) {
                    DB::table($tableName)->where('id', $record->id)->update(['request_id' => Str::uuid()]);
                }

                // Make NOT NULL and UNIQUE
                Schema::table($tableName, function (Blueprint $table) {
                    $table->uuid('request_id')->nullable(false)->unique()->change();
                });
            }
        }

        // 3. Driver Assignment Lifecycle
        if (Schema::hasTable('driver_assignments')) {
            Schema::table('driver_assignments', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_assignments', 'status')) {
                    $table->string('status', 30)->default('ASSIGNED');
                    $table->timestamp('assigned_at')->nullable();
                    $table->timestamp('accepted_at')->nullable();
                    $table->timestamp('started_at')->nullable();
                    $table->timestamp('completed_at')->nullable();
                    $table->timestamp('cancelled_at')->nullable();
                    $table->string('cancel_reason')->nullable();
                    $table->foreignUuid('reassigned_from')->nullable()->constrained('driver_assignments')->nullOnDelete();
                    $table->foreignUuid('reassigned_to')->nullable()->constrained('driver_assignments')->nullOnDelete();
                }
            });
            // Backfill assigned_at
            DB::table('driver_assignments')->update(['assigned_at' => DB::raw('created_at')]);
        }

        // 4. Branch/Hub Tracking for Shipments
        if (Schema::hasTable('shipments')) {
            Schema::table('shipments', function (Blueprint $table) {
                if (!Schema::hasColumn('shipments', 'origin_branch_id')) {
                    $table->foreignUuid('origin_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                    $table->foreignUuid('destination_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                    $table->foreignUuid('current_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                    $table->foreignUuid('current_hub_id')->nullable()->constrained('hubs')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        // 4.
        if (Schema::hasTable('shipments')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropForeign(['origin_branch_id']);
                $table->dropForeign(['destination_branch_id']);
                $table->dropForeign(['current_branch_id']);
                $table->dropForeign(['current_hub_id']);
                $table->dropColumn(['origin_branch_id', 'destination_branch_id', 'current_branch_id', 'current_hub_id']);
            });
        }

        // 3.
        if (Schema::hasTable('driver_assignments')) {
            Schema::table('driver_assignments', function (Blueprint $table) {
                $table->dropForeign(['reassigned_from']);
                $table->dropForeign(['reassigned_to']);
                $table->dropColumn([
                    'status', 'assigned_at', 'accepted_at', 'started_at', 
                    'completed_at', 'cancelled_at', 'cancel_reason', 
                    'reassigned_from', 'reassigned_to'
                ]);
            });
        }

        // 2.
        $idempotencyTables = [
            'payments', 'wallet_transactions', 'refunds', 'cod_settlements', 'referrals'
        ];
        foreach ($idempotencyTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'request_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropUnique(['request_id']);
                    $table->dropColumn('request_id');
                });
            }
        }

        // 1.
        $tablesWithSoftDeletes = [
            'shipments', 'delivery_run_sheets', 'pickup_requests',
            'payments', 'wallets', 'driver_assignments'
        ];
        foreach ($tablesWithSoftDeletes as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
