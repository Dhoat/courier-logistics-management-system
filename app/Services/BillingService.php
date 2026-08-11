<?php

namespace App\Services;

use App\Models\User;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Shipment;
use App\Models\CustomerLedger;
use App\Models\LkpStatus;
use App\Models\SystemSetting;
use App\Enums\InvoiceStatus;
use App\Enums\LedgerReferenceType;
use App\Events\InvoiceGenerated;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function generateInvoice(User $customer): ?Invoice
    {
        return $this->generateInvoiceForPeriod($customer, now()->subDays(30), now());
    }

    public function generateInvoiceForPeriod(User $customer, Carbon $from, Carbon $to): ?Invoice
    {
        $lock = Cache::lock("invoice_generation_{$customer->id}", 10);
        
        if (!$lock->get()) {
            throw ValidationException::withMessages(['invoice' => 'Invoice generation is already in progress for this customer.']);
        }

        try {
            return DB::transaction(function () use ($customer, $from, $to) {
                // Find shipments not invoiced
                // We use is_rto, cancelled statuses, etc.
                $shipments = Shipment::where('sender_id', $customer->id)
                    ->where('sender_type', 'REGISTERED')
                    ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
                    ->whereDoesntHave('invoiceItems') // Ensure shipment isn't already invoiced
                    ->get();

                // Filter out cancelled shipments (assuming CANCELLED status code exists, or handle accordingly)
                // For this example, we assume we want all non-cancelled ones that are valid for invoicing.
                // We will just process the ones found. If 0, return null.
                if ($shipments->isEmpty()) {
                    return null;
                }

                $gstPercentage = $this->getGstPercentage();
                $subtotal = 0;
                $invoiceItemsData = [];

                $invoiceNumber = $this->generateInvoiceNumber();

                foreach ($shipments as $shipment) {
                    $charge = $shipment->charges ?? 0;
                    $rtoCharge = $shipment->rto_charge ?? 0;
                    $amount = $charge + $rtoCharge;
                    $subtotal += $amount;

                    $invoiceItemsData[] = [
                        'shipment_id' => $shipment->id,
                        'description' => "Shipment AWB: {$shipment->awb_number}",
                        'quantity' => 1,
                        'unit_price' => $amount,
                        'amount' => $amount,
                        // Snapshots
                        'shipment_awb_snapshot' => $shipment->awb_number,
                        'customer_name_snapshot' => $customer->name,
                        'shipment_charge_snapshot' => $charge,
                        'rto_charge_snapshot' => $rtoCharge,
                        'gst_percentage_snapshot' => $gstPercentage,
                        'gst_amount_snapshot' => round($amount * ($gstPercentage / 100), 2),
                        'sender_name_snapshot' => $customer->name,
                        'receiver_name_snapshot' => $shipment->receiver_name,
                        'weight_snapshot' => $shipment->weight,
                        'service_type_snapshot' => null, // Provide if available
                    ];
                }

                $gstAmount = round($subtotal * ($gstPercentage / 100), 2);
                $totalAmount = $subtotal + $gstAmount;
                $dueDateDays = SystemSetting::where('setting_key', 'default_payment_due_days')->value('setting_value') ?? 15;

                $generatedStatus = LkpStatus::where('code', InvoiceStatus::GENERATED->value)->first();

                $invoice = Invoice::create([
                    'invoice_number' => $invoiceNumber,
                    'customer_id' => $customer->id,
                    'billing_period_from' => $from,
                    'billing_period_to' => $to,
                    'subtotal' => $subtotal,
                    'gst_amount' => $gstAmount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => 0,
                    'balance_amount' => $totalAmount,
                    'status_id' => $generatedStatus->id,
                    'due_date' => now()->addDays((int)$dueDateDays),
                    'generated_at' => now(),
                    'currency_code' => 'INR',
                ]);

                foreach ($invoiceItemsData as $itemData) {
                    $itemData['invoice_id'] = $invoice->id;
                    InvoiceItem::create($itemData);
                }

                // Ledger Entry (Debit)
                $this->addLedgerEntry(
                    $customer,
                    LedgerReferenceType::INVOICE->value,
                    $invoice->id,
                    $totalAmount,
                    0,
                    "Invoice generated: {$invoiceNumber}"
                );

                event(new InvoiceGenerated($invoice));

                return $invoice;
            });
        } finally {
            $lock->release();
        }
    }

    public function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $lastInvoice = Invoice::where('invoice_number', 'like', "INV-{$date}-%")->orderBy('invoice_number', 'desc')->first();
        
        if ($lastInvoice) {
            $lastSequence = intval(substr($lastInvoice->invoice_number, -6));
            $nextSequence = str_pad((string)($lastSequence + 1), 6, '0', STR_PAD_LEFT);
        } else {
            $nextSequence = '000001';
        }

        return "INV-{$date}-{$nextSequence}";
    }

    public function addLedgerEntry(User $customer, string $refType, string $refId, float $debit, float $credit, string $remarks): CustomerLedger
    {
        // Must be in a transaction
        $lastEntry = CustomerLedger::where('customer_id', $customer->id)->latest('created_at')->orderBy('id', 'desc')->first();
        $previousBalance = $lastEntry ? $lastEntry->balance_after : 0;
        
        $balanceAfter = $previousBalance + $debit - $credit;

        return CustomerLedger::create([
            'customer_id' => $customer->id,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'debit' => $debit,
            'credit' => $credit,
            'balance_after' => $balanceAfter,
            'remarks' => $remarks,
        ]);
    }

    public function calculateOutstanding(User $customer): float
    {
        $statuses = LkpStatus::whereIn('code', [
            InvoiceStatus::GENERATED->value,
            InvoiceStatus::PARTIALLY_PAID->value,
            InvoiceStatus::OVERDUE->value
        ])->pluck('id');

        return Invoice::where('customer_id', $customer->id)
            ->whereIn('status_id', $statuses)
            ->sum('balance_amount');
    }

    public function calculateCreditLimit(User $customer): bool
    {
        $enabled = SystemSetting::where('setting_key', 'customer_credit_limit_enabled')->value('setting_value') === 'true';
        if (!$enabled) {
            return true; // OK
        }

        $limit = (float) (SystemSetting::where('setting_key', 'default_customer_credit_limit')->value('setting_value') ?? 50000);
        $outstanding = $this->calculateOutstanding($customer);

        return $outstanding <= $limit;
    }

    public function updateInvoiceStatus(Invoice $invoice): void
    {
        // Don't update if cancelled
        $cancelledStatusId = LkpStatus::where('code', InvoiceStatus::CANCELLED->value)->value('id');
        if ($invoice->status_id === $cancelledStatusId) {
            return;
        }

        $statusCode = InvoiceStatus::GENERATED->value;
        if ($invoice->paid_amount >= $invoice->total_amount) {
            $statusCode = InvoiceStatus::PAID->value;
        } elseif ($invoice->paid_amount > 0) {
            $statusCode = InvoiceStatus::PARTIALLY_PAID->value;
        } elseif ($invoice->due_date < now()->startOfDay()) {
            $statusCode = InvoiceStatus::OVERDUE->value;
        }

        $newStatusId = LkpStatus::where('code', $statusCode)->value('id');
        $invoice->update(['status_id' => $newStatusId]);
    }

    public function generateInvoicePdf(Invoice $invoice)
    {
        $invoice->load(['items', 'customer']);
        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice]);
    }

    public function cancelInvoice(Invoice $invoice, User $admin, string $reason): void
    {
        DB::transaction(function () use ($invoice, $admin, $reason) {
            $paidStatusId = LkpStatus::where('code', InvoiceStatus::PAID->value)->value('id');
            if ($invoice->status_id === $paidStatusId && empty($reason)) {
                throw ValidationException::withMessages(['reason' => 'Cancellation reason is required for PAID invoices.']);
            }

            $cancelledStatusId = LkpStatus::where('code', InvoiceStatus::CANCELLED->value)->value('id');
            $invoice->update([
                'status_id' => $cancelledStatusId,
                'cancelled_at' => now(),
                'cancelled_by' => $admin->id,
                'cancellation_reason' => $reason,
            ]);

            // Reverse the initial debit
            $this->addLedgerEntry(
                $invoice->customer,
                LedgerReferenceType::INVOICE->value,
                $invoice->id,
                0,
                $invoice->total_amount,
                "Invoice cancellation: {$invoice->invoice_number}"
            );

            // Audit
            activity()
                ->performedOn($invoice)
                ->causedBy($admin)
                ->log("Invoice Cancelled: {$reason}");
        });
    }

    protected function getGstPercentage(): float
    {
        return (float) (SystemSetting::where('setting_key', 'gst_percentage')->value('setting_value') ?? 18.00);
    }
}
