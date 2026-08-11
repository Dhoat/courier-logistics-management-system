<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Referral;
use Illuminate\Support\Facades\DB;
use Exception;

use App\Services\IdempotencyService;

class ReferralService
{
    protected WalletService $walletService;
    protected IdempotencyService $idempotencyService;

    public function __construct(WalletService $walletService, ?IdempotencyService $idempotencyService = null)
    {
        $this->walletService = $walletService;
        $this->idempotencyService = $idempotencyService ?? app(IdempotencyService::class);
    }

    public function registerReferral(string $referrerCustomerId, string $referredCustomerId, string $referralCode): Referral
    {
        return DB::transaction(function () use ($referrerCustomerId, $referredCustomerId, $referralCode) {
            
            if ($referrerCustomerId === $referredCustomerId) {
                throw new Exception("Self referral is blocked.");
            }

            // Check if referred customer has already been referred
            if (Referral::where('referred_customer_id', $referredCustomerId)->exists()) {
                throw new Exception("Duplicate referral blocked.");
            }

            // A customer can only refer someone who hasn't been referred yet
            return Referral::create([
                'referrer_customer_id' => $referrerCustomerId,
                'referred_customer_id' => $referredCustomerId,
                'referral_code' => $referralCode,
                'reward_amount' => 50.00,
                'status' => 'PENDING',
                'request_id' => $this->idempotencyService->generate(),
            ]);
        });
    }

    public function processRewardOnFinancialSettlement(string $referredCustomerId): ?Referral
    {
        return DB::transaction(function () use ($referredCustomerId) {
            $referral = Referral::where('referred_customer_id', $referredCustomerId)
                ->where('status', 'PENDING')
                ->lockForUpdate()
                ->first();

            if (!$referral) {
                return null;
            }

            // Check if expired
            if ($referral->created_at->diffInDays(now()) > 90) {
                $referral->status = 'EXPIRED';
                $referral->save();
                return $referral;
            }

            // Trigger reward
            $referral->status = 'QUALIFIED';
            $referral->qualified_at = now();
            $referral->save();

            // Reward both referrer and referred
            $referrerWallet = Customer::find($referral->referrer_customer_id)->wallet;
            $referredWallet = Customer::find($referral->referred_customer_id)->wallet;

            if ($referrerWallet) {
                $this->walletService->credit(
                    $referrerWallet->id,
                    $referral->reward_amount,
                    Referral::class,
                    $referral->id,
                    "Referral Reward",
                    "REF_REW_RER_" . $referral->id
                );
            }

            if ($referredWallet) {
                $this->walletService->credit(
                    $referredWallet->id,
                    $referral->reward_amount,
                    Referral::class,
                    $referral->id,
                    "Referral Reward Signup",
                    "REF_REW_RED_" . $referral->id
                );
            }

            $referral->status = 'REWARDED';
            $referral->rewarded_at = now();
            $referral->save();

            return $referral;
        });
    }

    public function expireOldReferrals()
    {
        Referral::where('status', 'PENDING')
            ->where('created_at', '<', now()->subDays(90))
            ->update(['status' => 'EXPIRED']);
    }
}
