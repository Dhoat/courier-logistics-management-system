<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_customer_id_issue_date_index');
            // Drop issue_date to match requested schema (or keep if necessary, but request said replace)
            $table->dropColumn('issue_date');
            
            $table->date('billing_period_from')->nullable();
            $table->date('billing_period_to')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('gst_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('balance_amount', 10, 2)->default(0);
            $table->timestamp('generated_at')->nullable();
            
            // Audit Fields
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignUuid('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            
            // Currency
            $table->string('currency_code', 3)->default('INR');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            
            // Snapshot Fields (Mandatory)
            $table->string('shipment_awb_snapshot')->nullable();
            $table->string('customer_name_snapshot')->nullable();
            $table->decimal('shipment_charge_snapshot', 10, 2)->nullable();
            $table->decimal('rto_charge_snapshot', 10, 2)->nullable();
            $table->decimal('gst_percentage_snapshot', 5, 2)->nullable();
            $table->decimal('gst_amount_snapshot', 10, 2)->nullable();
            
            // Snapshot Fields (Optional)
            $table->string('sender_name_snapshot')->nullable();
            $table->string('receiver_name_snapshot')->nullable();
            $table->decimal('weight_snapshot', 10, 2)->nullable();
            $table->string('service_type_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn([
                'quantity', 'unit_price', 'shipment_awb_snapshot', 'customer_name_snapshot',
                'shipment_charge_snapshot', 'rto_charge_snapshot', 'gst_percentage_snapshot',
                'gst_amount_snapshot', 'sender_name_snapshot', 'receiver_name_snapshot',
                'weight_snapshot', 'service_type_snapshot'
            ]);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->date('issue_date')->nullable();
            $table->index(['customer_id', 'issue_date'], 'invoices_customer_id_issue_date_index');
            
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn([
                'billing_period_from', 'billing_period_to', 'subtotal', 'gst_amount', 
                'paid_amount', 'balance_amount', 'generated_at', 'cancelled_at', 
                'cancelled_by', 'cancellation_reason', 'currency_code'
            ]);
        });
    }
};
