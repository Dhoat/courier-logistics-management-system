<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tracking_histories
        Schema::table('tracking_histories', function (Blueprint $table) {
            $table->dropForeign(['shipment_id']);
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // shipment_scans
        Schema::table('shipment_scans', function (Blueprint $table) {
            $table->dropForeign(['shipment_id']);
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // manifest_shipments
        Schema::table('manifest_shipments', function (Blueprint $table) {
            $table->dropForeign(['manifest_id']);
            $table->dropForeign(['shipment_id']);
            $table->foreign('manifest_id')->references('id')->on('manifests')->restrictOnDelete();
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // bag_shipments
        Schema::table('bag_shipments', function (Blueprint $table) {
            $table->dropForeign(['bag_id']);
            $table->dropForeign(['shipment_id']);
            $table->foreign('bag_id')->references('id')->on('bags')->restrictOnDelete();
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // drs_shipments
        Schema::table('drs_shipments', function (Blueprint $table) {
            $table->dropForeign(['delivery_run_sheet_id']);
            $table->dropForeign(['shipment_id']);
            $table->foreign('delivery_run_sheet_id')->references('id')->on('delivery_run_sheets')->restrictOnDelete();
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // delivery_pods
        Schema::table('delivery_pods', function (Blueprint $table) {
            $table->dropForeign(['shipment_id']);
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // ndrs
        Schema::table('ndrs', function (Blueprint $table) {
            $table->dropForeign(['shipment_id']);
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });

        // rate_card_surcharges
        Schema::table('rate_card_surcharges', function (Blueprint $table) {
            $table->dropForeign(['rate_card_id']);
            $table->foreign('rate_card_id')->references('id')->on('rate_cards')->restrictOnDelete();
        });

        // invoice_items
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
        });

        // payments
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
        });

        // customer_ledgers
        Schema::table('customer_ledgers', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->foreign('customer_id')->references('id')->on('users')->restrictOnDelete();
        });

        // cod_settlements_items
        Schema::table('cod_settlement_items', function (Blueprint $table) {
            $table->dropForeign(['settlement_id']);
            $table->dropForeign(['shipment_id']);
            $table->foreign('settlement_id')->references('id')->on('cod_settlements')->restrictOnDelete();
            $table->foreign('shipment_id')->references('id')->on('shipments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // ... (down method simplified for brevity, reversing the restrictOnDelete)
    }
};
