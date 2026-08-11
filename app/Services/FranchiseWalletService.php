<?php

namespace App\Services;

use App\Models\Franchise;
use App\Models\FranchiseWallet;
use App\Models\FranchiseWalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Exception;

class FranchiseWalletService
{
    protected IdempotencyService $idempotencyService;

    public function __construct(IdempotencyService $idempotencyService)
    {
        $this->idempotencyService = $idempotencyService;
    }

    /**
     * Process a transaction on a franchise wallet.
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
    ): FranchiseWalletTransaction {
        return DB::transaction(function () use (
            $franchiseId, $type, $amount, $requestId, $remarks, $referenceType, $referenceId, $currency
        ) {
            $franchise = Franchise::findOrFail($franchiseId);
            
            if (!$franchise->is_active) {
                throw new Exception("Franchise is not active. Wallet operations forbidden.");
            }

            // Generate or Validate Idempotency
            $this->idempotencyService->validate('franchise_wallet_transaction', $requestId);

            // Lock Wallet
            $wallet = FranchiseWallet::where('franchise_id', $franchiseId)->lockForUpdate()->first();
            
            if (!$wallet) {
                // Auto-create wallet if missing
                $wallet = FranchiseWallet::create([
                    'franchise_id' => $franchiseId,
                    'balance' => 0,
                    'is_active' => true,
                    'activated_at' => now(),
                ]);
            }

            if (!$wallet->is_active) {
                throw new Exception("Franchise Wallet is not active.");
            }

            // Determine if credit or debit
            $isCredit = in_array($type, ['CREDIT', 'COMMISSION', 'ADJUSTMENT', 'REVERSAL']);
            $isDebit = in_array($type, ['DEBIT', 'SETTLEMENT', 'PENALTY', 'SECURITY_DEPOSIT']);

            if (!$isCredit && !$isDebit) {
                throw new Exception("Invalid transaction type: {$type}");
            }

            $currentBalance = $wallet->balance;

            if ($isCredit) {
                $closingBalance = $currentBalance + $amount;
            } else {
                $closingBalance = $currentBalance - $amount;
            }

            // Create Transaction
            $transaction = FranchiseWalletTransaction::create([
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

            // Update Cached Balance
            $wallet->update(['balance' => $closingBalance]);

            // Consume Idempotency Key
            $this->idempotencyService->consume('franchise_wallet_transaction', $requestId, $transaction->id);

            // Log Audit
            app(AuditService::class)->log(
                $franchise,
                "franchise_wallet_{$type}",
                $transaction->toArray(),
                null,
                auth()->id() ?? null
            );

            // Log Financial Timeline
            app(FinancialTimelineService::class)->log(
                $franchise,
                "WALLET_{$type}",
                $amount,
                $closingBalance,
                $currency,
                $remarks,
                $referenceType,
                $referenceId
            );

            // Dispatch Event
            Event::dispatch(new \App\Events\WalletCredited($transaction)); // Using same event conceptually or a new FranchiseWalletUpdated event

            return $transaction;
        });
    }

    /**
     * Reverse a transaction. Never edit, only reverse.
     */
    public function reverseTransaction(FranchiseWalletTransaction $transaction, string $remarks = 'Reversal'): FranchiseWalletTransaction
    {
        $reversalRequestId = Str::uuid()->toString();
        
        $reversalType = in_array($transaction->type, ['CREDIT', 'COMMISSION']) ? 'DEBIT' : 'REVERSAL'; // Logical mapping for reversal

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
