<?php

namespace App\Services;

use App\Models\User;
use App\Models\Shipment;
use App\Models\CodSettlement;
use App\Models\CodSettlementItem;
use App\Enums\CodSettlementStatus;
use App\Enums\LedgerReferenceType;
use App\Enums\ShipmentStatus;
use App\Models\LkpStatus;
use App\Events\CodSettled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class CodSettlementService
{
    protected BillingService $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function generateSettlement(User $customer): ?CodSettlement
    {
        $lock = Cache::lock("cod_settlement_generation_{$customer->id}", 10);
        
        if (!$lock->get()) {
            throw ValidationException::withMessages(['cod' => 'Settlement generation is already in progress for this customer.']);
        }

        try {
            return DB::transaction(function () use ($customer) {
                $deliveredStatusId = LkpStatus::where('code', ShipmentStatus::DELIVERED->value)->value('id');

                // Find delivered shipments with COD that haven't been settled yet
                $shipments = Shipment::where('sender_id', $customer->id)
                    ->where('sender_type', 'REGISTERED')
                    ->where('status_id', $deliveredStatusId)
                    ->where('cod_amount', '>', 0)
                    ->whereDoesntHave('codSettlementItem')
                    ->get();

                if ($shipments->isEmpty()) {
                    return null;
                }

                $settlementNumber = 'SET-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

                $settlement = CodSettlement::create([
                    'customer_id' => $customer->id,
                    'settlement_number' => $settlementNumber,
                    'amount_collected' => 0,
                    'amount_payable' => 0,
                    'status' => CodSettlementStatus::PENDING->value,
                    'currency_code' => 'INR',
                ]);

                $totalCollected = 0;
                $totalCharges = 0;
                $totalPayable = 0;

                foreach ($shipments as $shipment) {
                    $codAmount = (float) $shipment->cod_amount;
                    // Example charge logic: maybe a small percentage or fixed fee for COD
                    $charge = 0; 
                    $netAmount = $codAmount - $charge;

                    CodSettlementItem::create([
                        'settlement_id' => $settlement->id,
                        'shipment_id' => $shipment->id,
                        'cod_amount' => $codAmount,
                        'charges' => $charge,
                        'net_amount' => $netAmount,
                    ]);

                    $totalCollected += $codAmount;
                    $totalCharges += $charge;
                    $totalPayable += $netAmount;
                }

                $settlement->update([
                    'amount_collected' => $totalCollected,
                    'amount_payable' => $totalPayable,
                ]);

                return $settlement;
            });
        } finally {
            $lock->release();
        }
    }

    public function markSettled(CodSettlement $settlement): CodSettlement
    {
        return DB::transaction(function () use ($settlement) {
            if ($settlement->status === CodSettlementStatus::SETTLED->value) {
                throw ValidationException::withMessages(['cod' => 'Settlement is already settled.']);
            }
            if ($settlement->status === CodSettlementStatus::CANCELLED->value) {
                throw ValidationException::withMessages(['cod' => 'Cannot settle a cancelled settlement.']);
            }

            $settlement->update([
                'status' => CodSettlementStatus::SETTLED->value,
                'settled_at' => now(),
            ]);

            // Ledger Entry (Credit)
            $this->billingService->addLedgerEntry(
                $settlement->customer,
                LedgerReferenceType::COD_SETTLEMENT->value,
                $settlement->id,
                0,
                $settlement->amount_payable,
                "COD Settlement: {$settlement->settlement_number}"
            );

            event(new CodSettled($settlement));

            return $settlement;
        });
    }
}
