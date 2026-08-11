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
            $table->uuid('sender_id')->nullable()->change();
            
            $table->string('sender_type')->default('REGISTERED')->after('sender_id');
            $table->string('sender_name_snapshot')->nullable()->after('sender_type');
            $table->string('sender_phone_snapshot')->nullable()->after('sender_name_snapshot');
            $table->string('sender_email_snapshot')->nullable()->after('sender_phone_snapshot');
            $table->text('sender_address_snapshot')->nullable()->after('sender_email_snapshot');
            $table->string('sender_gst_snapshot')->nullable()->after('sender_address_snapshot');
            $table->timestamp('walkin_converted_at')->nullable()->after('sender_gst_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->uuid('sender_id')->nullable(false)->change();
            
            $table->dropColumn([
                'sender_type',
                'sender_name_snapshot',
                'sender_phone_snapshot',
                'sender_email_snapshot',
                'sender_address_snapshot',
                'sender_gst_snapshot',
                'walkin_converted_at',
            ]);
        });
    }
};
