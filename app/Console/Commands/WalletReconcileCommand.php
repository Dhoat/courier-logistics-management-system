<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WalletReconcileCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wallet:reconcile';
    protected $description = 'Rebuilds wallet balances directly from the ledger as the source of truth.';

    public function handle()
    {
        $this->info("Starting Wallet Reconciliation...");

        $wallets = \App\Models\Wallet::all();

        foreach ($wallets as $wallet) {
            $ledgerBalance = \App\Models\WalletTransaction::where('wallet_id', $wallet->id)
                ->whereIn('type', ['CREDIT', 'REFUND', 'REVERSAL', 'REFERRAL_REWARD', 'COD_SETTLEMENT', 'ADJUSTMENT'])
                ->sum('amount') 
                - 
                \App\Models\WalletTransaction::where('wallet_id', $wallet->id)
                ->whereIn('type', ['DEBIT', 'PENALTY'])
                ->sum('amount');

            if (round($wallet->balance, 2) !== round($ledgerBalance, 2)) {
                $this->warn("Mismatch for Wallet ID: {$wallet->id}. Cached: {$wallet->balance}, Ledger: {$ledgerBalance}. Fixing...");
                $wallet->balance = $ledgerBalance;
                $wallet->save();
            }
        }

        $this->info("Wallet Reconciliation Complete.");
    }
}
