<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\RateCardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RateCardApiController extends Controller
{
    protected RateCardService $rateCardService;

    public function __construct(RateCardService $rateCardService)
    {
        $this->rateCardService = $rateCardService;
    }

    public function calculate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|uuid',
            'origin_zone_id' => 'required|uuid',
            'destination_zone_id' => 'required|uuid',
            'service_type_id' => 'required|uuid',
            'length' => 'required|numeric|min:0.1',
            'width' => 'required|numeric|min:0.1',
            'height' => 'required|numeric|min:0.1',
            'weight' => 'required|numeric|min:0.1',
            'is_cod' => 'boolean',
            'cod_amount' => 'required_if:is_cod,true|numeric|min:0',
            'surcharges' => 'nullable|array',
            'surcharges.*' => 'string'
        ]);

        $volumetricWeight = $this->rateCardService->calculateVolumetricWeight(
            $validated['length'], 
            $validated['width'], 
            $validated['height']
        );

        $chargeableWeight = max($validated['weight'], $volumetricWeight);

        $rateCard = $this->rateCardService->fetchApplicableRateCard(
            $validated['origin_zone_id'],
            $validated['destination_zone_id'],
            $validated['service_type_id'],
            $chargeableWeight,
            $validated['customer_id'] ?? null
        );

        if (!$rateCard) {
            return response()->json([
                'error' => 'No applicable rate card found for the specified routes and weight slab.'
            ], 404);
        }

        $requestedSurcharges = $validated['surcharges'] ?? [];
        if (!empty($validated['is_cod']) && $validated['is_cod'] === true) {
            $requestedSurcharges[] = 'COD';
        }

        $codAmount = $validated['cod_amount'] ?? 0;

        $charges = $this->rateCardService->calculateTotalCharges(
            $rateCard,
            $validated['weight'],
            $volumetricWeight,
            $requestedSurcharges,
            $codAmount
        );

        return response()->json($charges, 200);
    }
}
