<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->text('pickup_address_snapshot')->nullable()->after('completed_at');
            $table->string('contact_name', 100)->nullable()->after('pickup_address_snapshot');
            $table->string('contact_phone', 20)->nullable()->after('contact_name');
            $table->text('remarks')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->dropColumn(['pickup_address_snapshot', 'contact_name', 'contact_phone', 'remarks']);
        });
    }
};
