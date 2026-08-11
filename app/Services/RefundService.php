<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Str;

class RefundService
{
    protected WalletService $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    public function processRefund(string $paymentId, float $amount, string $reason): Refund
    {
        return DB::transaction(function () use ($paymentId, $amount, $reason) {
            $payment = Payment::where('id', $paymentId)->lockForUpdate()->firstOrFail();

            if (!in_array($payment->status, ['PAID', 'PARTIALLY_REFUNDED'])) {
                throw new Exception("Payment cannot be refunded from status: " . $payment->status);
            }

            // Check total refunded amount doesn't exceed payment amount
            $totalRefunded = $payment->refunds()->whereIn('status', ['PENDING', 'PROCESSED'])->sum('amount');
            if (($totalRefunded + $amount) > $payment->amount) {
                throw new Exception("Refund amount exceeds total paid amount.");
            }

            $refundDestination = ($amount < 500) ? 'WALLET' : 'ORIGINAL_GATEWAY';

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'refund_destination' => $refundDestination,
                'status' => 'PENDING',
                'amount' => $amount,
                'reason' => $reason,
            ]);

            if ($refundDestination === 'WALLET' && $payment->customer_id) {
                // Instantly credit to wallet
                $wallet = $payment->customer->wallet;
                if ($wallet) {
                    $this->walletService->credit(
                        $wallet->id, 
                        $amount, 
                        Refund::class, 
                        $refund->id, 
                        "Refund for payment: {$payment->id}", 
                        "REFUND_" . $refund->id
                    );
                    $refund->status = 'PROCESSED';
                    $refund->save();
                }
            } else {
                // Here we would typically dispatch a Job to handle the external gateway refund asynchronously
                // Job::dispatch($refund);
            }

            // Update payment status
            $newTotalRefunded = $totalRefunded + $amount;
            if ($newTotalRefunded == $payment->amount) {
                $payment->status = 'REFUNDED';
            } else {
                $payment->status = 'PARTIALLY_REFUNDED';
            }
            $payment->save();

            return $refund;
        });
    }
}
