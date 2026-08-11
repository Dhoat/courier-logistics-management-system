<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\RtoService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class RtoController extends Controller
{
    protected RtoService $rtoService;

    public function __construct(RtoService $rtoService)
    {
        $this->rtoService = $rtoService;
    }

    /**
     * Initiate a new RTO for a shipment.
     */
    public function store(Request $request, string $id): JsonResponse
    {
        $shipment = Shipment::findOrFail($id);

        $this->authorize('rto', $shipment);

        try {
            $rtoShipment = $this->rtoService->createReverseShipment($shipment);

            return response()->json([
                'message' => 'RTO successfully initiated.',
                'rto_awb' => $rtoShipment->awb_number,
                'rto_id' => $rtoShipment->id
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'RTO Initiation Failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to initiate RTO.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a list of active RTO shipments.
     */
    public function index(Request $request): JsonResponse
    {
        $rtos = Shipment::where('is_rto', true)
            ->with(['parentShipment', 'status', 'originBranch', 'destinationBranch'])
            ->paginate($request->get('per_page', 15));

        return response()->json($rtos);
    }

    /**
     * Get details of a specific RTO shipment.
     */
    public function show(string $id): JsonResponse
    {
        $rto = Shipment::where('is_rto', true)
            ->with(['parentShipment', 'status', 'originBranch', 'destinationBranch', 'trackingHistories.status'])
            ->findOrFail($id);

        return response()->json($rto);
    }
}
