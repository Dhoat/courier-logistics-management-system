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
        $tables = [
            'franchises',
            'franchise_wallets',
            'franchise_settlements',
            'franchise_commissions',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('is_active')->default(false);
                $table->timestamp('activated_at')->nullable();
                $table->foreignUuid('activated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('deactivated_at')->nullable();
                $table->foreignUuid('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'franchises',
            'franchise_wallets',
            'franchise_settlements',
            'franchise_commissions',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['activated_by']);
                $table->dropForeign(['deactivated_by']);
                $table->dropColumn([
                    'is_active', 'activated_at', 'activated_by', 
                    'deactivated_at', 'deactivated_by'
                ]);
            });
        }
    }
};
