<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LkpNdrReason;
use App\Models\Shipment;
use App\Services\NdrService;
use Illuminate\Http\Request;
use Exception;

class NdrController extends Controller
{
    protected NdrService $ndrService;

    public function __construct(NdrService $ndrService)
    {
        $this->ndrService = $ndrService;
    }

    public function getReasons()
    {
        $reasons = LkpNdrReason::where('is_active', true)->get(['id', 'code', 'name']);
        
        return response()->json([
            'success' => true,
            'data' => $reasons
        ]);
    }

    public function logNdr(Request $request, $id)
    {
        $request->validate([
            'reason_id' => 'required|exists:lkp_ndr_reasons,id',
            'remarks' => 'nullable|string'
        ]);

        $shipment = Shipment::findOrFail($id);

        $this->authorize('ndr', $shipment);

        try {
            $ndr = $this->ndrService->logNdr($shipment, $request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'NDR logged successfully',
                'data' => [
                    'ndr_id' => $ndr->id,
                    'status' => $ndr->status->value
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
