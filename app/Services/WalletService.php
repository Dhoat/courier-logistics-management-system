<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class WalletService
{
    public function credit(string $walletId, float $amount, string $referenceType, string $referenceId, string $remarks, string $requestId, array $metadata = []): WalletTransaction
    {
        return DB::transaction(function () use ($walletId, $amount, $referenceType, $referenceId, $remarks, $requestId, $metadata) {
            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            // Prevent duplicate transaction based on request_id
            if (WalletTransaction::where('request_id', $requestId)->exists()) {
                throw new Exception("Duplicate transaction request");
            }

            $wallet->balance += $amount;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'CREDIT',
                'amount' => $amount,
                'closing_balance' => $wallet->balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'remarks' => $remarks,
                'request_id' => $requestId,
                'metadata' => $metadata,
            ]);
        });
    }

    public function debit(string $walletId, float $amount, string $referenceType, string $referenceId, string $remarks, string $requestId, array $metadata = []): WalletTransaction
    {
        return DB::transaction(function () use ($walletId, $amount, $referenceType, $referenceId, $remarks, $requestId, $metadata) {
            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            if (WalletTransaction::where('request_id', $requestId)->exists()) {
                throw new Exception("Duplicate transaction request");
            }

            $customer = $wallet->customer;
            $allowNegative = in_array($customer->customer_type, ['BUSINESS', 'CORPORATE']);

            if (!$allowNegative && ($wallet->balance - $amount) < 0) {
                throw new Exception("Insufficient balance");
            }

            if ($allowNegative && (($wallet->balance + $wallet->credit_limit) - $amount) < 0) {
                throw new Exception("Credit limit exceeded");
            }

            $wallet->balance -= $amount;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'DEBIT',
                'amount' => $amount,
                'closing_balance' => $wallet->balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'remarks' => $remarks,
                'request_id' => $requestId,
                'metadata' => $metadata,
            ]);
        });
    }

    public function freeze(string $walletId, float $amount, string $referenceType, string $referenceId, string $remarks, string $requestId, array $metadata = []): WalletTransaction
    {
        return DB::transaction(function () use ($walletId, $amount, $referenceType, $referenceId, $remarks, $requestId, $metadata) {
            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            if (WalletTransaction::where('request_id', $requestId)->exists()) {
                throw new Exception("Duplicate transaction request");
            }

            $wallet->frozen_balance += $amount;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'FREEZE',
                'amount' => $amount,
                'closing_balance' => $wallet->balance, // Balance does not change
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'remarks' => $remarks,
                'request_id' => $requestId,
                'metadata' => $metadata,
            ]);
        });
    }

    public function unfreeze(string $walletId, float $amount, string $referenceType, string $referenceId, string $remarks, string $requestId, array $metadata = []): WalletTransaction
    {
        return DB::transaction(function () use ($walletId, $amount, $referenceType, $referenceId, $remarks, $requestId, $metadata) {
            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            if (WalletTransaction::where('request_id', $requestId)->exists()) {
                throw new Exception("Duplicate transaction request");
            }

            if ($wallet->frozen_balance < $amount) {
                throw new Exception("Cannot unfreeze more than frozen balance");
            }

            $wallet->frozen_balance -= $amount;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'UNFREEZE',
                'amount' => $amount,
                'closing_balance' => $wallet->balance, // Balance does not change
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'remarks' => $remarks,
                'request_id' => $requestId,
                'metadata' => $metadata,
            ]);
        });
    }
}
