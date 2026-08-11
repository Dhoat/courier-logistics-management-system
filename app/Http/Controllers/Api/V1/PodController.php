<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\PodService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

class PodController extends Controller
{
    protected PodService $podService;

    public function __construct(PodService $podService)
    {
        $this->podService = $podService;
    }

    public function generateOtp(Request $request, string $id): JsonResponse
    {
        $shipment = Shipment::findOrFail($id);
        $this->authorize('deliver', $shipment);

        try {
            $otp = $this->podService->generateOtp($shipment);

            return response()->json([
                'message' => 'OTP generated successfully.',
                'otp' => $otp // For testing purposes, usually sent via SMS
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'OTP Generation Failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function verifyOtp(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'otp' => 'required|string|size:6'
        ]);

        $shipment = Shipment::findOrFail($id);
        $this->authorize('deliver', $shipment);

        try {
            $this->podService->verifyOtp($shipment, $request->input('otp'));

            return response()->json([
                'message' => 'OTP verified successfully.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'OTP Verification Failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function deliver(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'delivery_proof_type' => 'required|in:OTP,SIGNATURE,OTP_SIGNATURE,MANUAL_OVERRIDE',
            'signature_file' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'photo_file' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'delivery_latitude' => 'nullable|numeric|between:-90,90',
            'delivery_longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy' => 'nullable|numeric',
        ]);

        $shipment = Shipment::findOrFail($id);
        $this->authorize('deliver', $shipment);

        try {
            $data = $request->only([
                'delivery_proof_type',
                'delivery_latitude',
                'delivery_longitude',
                'gps_accuracy'
            ]);

            if ($request->hasFile('signature_file')) {
                $data['signature_path'] = $request->file('signature_file')->store('signatures', 'public');
            }

            if ($request->hasFile('photo_file')) {
                $data['photo_path'] = $request->file('photo_file')->store('delivery_photos', 'public');
            }

            $deliveredShipment = $this->podService->completeDelivery($shipment, $data);

            return response()->json([
                'message' => 'Shipment successfully delivered.',
                'shipment' => $deliveredShipment
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Delivery Failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to deliver shipment.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function downloadPod(Request $request, string $id)
    {
        $shipment = Shipment::findOrFail($id);
        $this->authorize('viewPod', $shipment);

        if (!$shipment->pod_generated_at) {
            return response()->json(['message' => 'POD not yet generated.'], 404);
        }

        try {
            $pdf = $this->podService->generatePodPdf($shipment);
            return $pdf->download("POD_{$shipment->awb_number}.pdf");
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to generate POD.', 'error' => $e->getMessage()], 500);
        }
    }
}
