<?php

namespace App\Services;

use App\Models\User;
use App\Models\Invoice;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\LedgerReferenceType;
use App\Events\PaymentReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    protected BillingService $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function recordPayment(Invoice $invoice, array $data, User $creator): Payment
    {
        // Check immutability? Paid invoices can still receive payments if there's balance, but paid invoices usually have 0 balance.
        // Actually, no. If PAID, it's immutable.
        if ($invoice->status->code === InvoiceStatus::PAID->value) {
            throw ValidationException::withMessages(['invoice' => 'Invoice is already fully paid.']);
        }
        if ($invoice->status->code === InvoiceStatus::CANCELLED->value) {
            throw ValidationException::withMessages(['invoice' => 'Cannot record payment for a cancelled invoice.']);
        }

        $idempotencyKey = $data['idempotency_key'] ?? null;

        if ($idempotencyKey) {
            $lock = Cache::lock("payment_idempotency_{$idempotencyKey}", 10);
            if (!$lock->get()) {
                throw ValidationException::withMessages(['payment' => 'Payment processing in progress.']);
            }
        }

        try {
            return DB::transaction(function () use ($invoice, $data, $creator, $idempotencyKey) {
                if ($idempotencyKey && Payment::where('idempotency_key', $idempotencyKey)->exists()) {
                    throw ValidationException::withMessages(['payment' => 'Duplicate payment idempotency key.']);
                }

                $amount = (float) $data['amount'];
                if ($amount <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
                }

                $payment = Payment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => $data['payment_method'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                    'paid_at' => now(),
                    'created_by' => $creator->id,
                    'idempotency_key' => $idempotencyKey,
                    'status' => PaymentStatus::SUCCESS->value,
                    'currency_code' => 'INR',
                ]);

                // Update invoice
                // Use lockForUpdate to avoid race condition on concurrent payments
                $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();
                $invoice->paid_amount += $amount;
                $invoice->balance_amount -= $amount;
                $invoice->save();

                $this->billingService->updateInvoiceStatus($invoice);

                // Ledger Entry (Credit)
                $this->billingService->addLedgerEntry(
                    $invoice->customer,
                    LedgerReferenceType::PAYMENT->value,
                    $payment->id,
                    0,
                    $amount,
                    "Payment received via {$payment->payment_method}"
                );

                \Illuminate\Support\Facades\Event::dispatch(new PaymentReceived($payment));

                return $payment;
            });
        } finally {
            if (isset($lock)) {
                $lock->release();
            }
        }
    }

    public function reversePayment(Payment $payment, User $reverser, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reverser, $reason) {
            if ($payment->status !== PaymentStatus::SUCCESS->value) {
                throw ValidationException::withMessages(['payment' => 'Only successful payments can be reversed.']);
            }

            $payment->update([
                'status' => PaymentStatus::REVERSED->value,
                'reversed_at' => now(),
                'reversed_by' => $reverser->id,
                'reversal_reason' => $reason,
            ]);

            $invoice = Invoice::where('id', $payment->invoice_id)->lockForUpdate()->first();
            $invoice->paid_amount -= $payment->amount;
            $invoice->balance_amount += $payment->amount;
            $invoice->save();

            $this->billingService->updateInvoiceStatus($invoice);

            // Ledger Entry (Debit to reverse the credit)
            $this->billingService->addLedgerEntry(
                $invoice->customer,
                LedgerReferenceType::PAYMENT->value,
                $payment->id,
                $payment->amount,
                0,
                "Payment Reversed: {$reason}"
            );

            activity()
                ->performedOn($payment)
                ->causedBy($reverser)
                ->log("Payment Reversed: {$reason}");

            return $payment;
        });
    }

    public function createPayment(string $customerId, string $payableType, string $payableId, float $amount, string $paymentMethod, string $currency, string $requestId, array $metadata = []): Payment
    {
        return DB::transaction(function () use ($customerId, $payableType, $payableId, $amount, $paymentMethod, $currency, $requestId, $metadata) {
            
            $existing = Payment::where('request_id', $requestId)->first();
            if ($existing) {
                return $existing; // Idempotent return
            }

            return Payment::create([
                'customer_id' => $customerId,
                'payable_type' => $payableType,
                'payable_id' => $payableId,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'currency' => $currency,
                'request_id' => $requestId,
                'status' => 'PENDING',
                'metadata' => $metadata,
            ]);
        });
    }

    public function authorizePayment(string $paymentId, string $gatewayTransactionId): Payment
    {
        return DB::transaction(function () use ($paymentId, $gatewayTransactionId) {
            $payment = Payment::where('id', $paymentId)->lockForUpdate()->firstOrFail();
            
            if ($payment->status !== 'PENDING') {
                throw new \Exception("Payment cannot be authorized from status: " . $payment->status);
            }

            $payment->status = 'AUTHORIZED';
            $payment->gateway_transaction_id = $gatewayTransactionId;
            $payment->save();

            return $payment;
        });
    }

    public function markAsPaid(string $paymentId): Payment
    {
        return DB::transaction(function () use ($paymentId) {
            $payment = Payment::where('id', $paymentId)->lockForUpdate()->firstOrFail();
            
            if (in_array($payment->status, ['PAID', 'FAILED', 'CANCELLED', 'EXPIRED'])) {
                throw new \Exception("Payment cannot be marked as paid from status: " . $payment->status);
            }

            $payment->status = 'PAID';
            $payment->paid_at = now();
            $payment->save();

            return $payment;
        });
    }
}
