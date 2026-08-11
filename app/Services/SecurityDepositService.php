<?php

namespace App\Services;

use App\Models\Franchise;
use App\Models\SecurityDepositTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Exception;

class SecurityDepositService
{
    protected IdempotencyService $idempotencyService;

    public function __construct(IdempotencyService $idempotencyService)
    {
        $this->idempotencyService = $idempotencyService;
    }

    /**
     * Process a security deposit transaction.
     */
    public function processTransaction(
        string $franchiseId,
        string $type,
        float $amount,
        string $requestId,
        string $remarks = null,
        string $referenceType = null,
        string $referenceId = null,
        string $currency = 'INR'
    ): SecurityDepositTransaction {
        return DB::transaction(function () use (
            $franchiseId, $type, $amount, $requestId, $remarks, $referenceType, $referenceId, $currency
        ) {
            $franchise = Franchise::lockForUpdate()->findOrFail($franchiseId);
            
            if (!$franchise->is_active) {
                throw new Exception("Franchise is not active. Security deposit operations forbidden.");
            }

            // Generate or Validate Idempotency
            $this->idempotencyService->validate('security_deposit_transaction', $requestId);

            // Determine if addition or deduction
            $isAddition = in_array($type, ['ADDITION', 'REVERSAL']);
            $isDeduction = in_array($type, ['DEDUCTION', 'PENALTY_ADJUSTMENT']);

            if (!$isAddition && !$isDeduction) {
                throw new Exception("Invalid security deposit transaction type: {$type}");
            }

            // Get current balance by summing previous transactions
            $totalAdditions = SecurityDepositTransaction::where('franchise_id', $franchiseId)
                ->whereIn('type', ['ADDITION', 'REVERSAL'])
                ->sum('amount');
                
            $totalDeductions = SecurityDepositTransaction::where('franchise_id', $franchiseId)
                ->whereIn('type', ['DEDUCTION', 'PENALTY_ADJUSTMENT'])
                ->sum('amount');

            $currentBalance = $totalAdditions - $totalDeductions;

            if ($isAddition) {
                $closingBalance = $currentBalance + $amount;
            } else {
                $closingBalance = $currentBalance - $amount;
            }

            // Create Transaction
            $transaction = SecurityDepositTransaction::create([
                'franchise_id' => $franchiseId,
                'request_id' => $requestId,
                'type' => $type,
                'amount' => $amount,
                'closing_balance' => $closingBalance,
                'currency' => $currency,
                'status' => 'COMPLETED',
                'processed_at' => now(),
                'remarks' => $remarks,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => auth()->id() ?? null,
            ]);

            // Consume Idempotency Key
            $this->idempotencyService->consume('security_deposit_transaction', $requestId, $transaction->id);

            // Log Audit
            app(AuditService::class)->log(
                $franchise,
                "security_deposit_{$type}",
                $transaction->toArray(),
                null,
                auth()->id() ?? null
            );

            // Log Financial Timeline
            app(FinancialTimelineService::class)->log(
                $franchise,
                "SECURITY_DEPOSIT_{$type}",
                $amount,
                $closingBalance,
                $currency,
                $remarks,
                $referenceType,
                $referenceId
            );

            // Dispatch Event
            Event::dispatch(new \App\Events\WalletCredited($transaction)); // Conceptual event

            return $transaction;
        });
    }

    /**
     * Reverse a transaction. Never edit, only reverse.
     */
    public function reverseTransaction(SecurityDepositTransaction $transaction, string $remarks = 'Reversal'): SecurityDepositTransaction
    {
        $reversalRequestId = Str::uuid()->toString();
        
        $reversalType = in_array($transaction->type, ['ADDITION']) ? 'DEDUCTION' : 'REVERSAL';

        return $this->processTransaction(
            $transaction->franchise_id,
            'REVERSAL',
            $transaction->amount, // Reversal amount
            $reversalRequestId,
            "Reversal of {$transaction->id}: {$remarks}",
            get_class($transaction),
            $transaction->id,
            $transaction->currency
        );
    }
}
