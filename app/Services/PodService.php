<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\TrackingHistory;
use App\Models\LkpStatus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\ShipmentStatus;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class PodService
{
    protected DrsService $drsService;
    protected TrackingService $trackingService;

    public function __construct(DrsService $drsService, TrackingService $trackingService)
    {
        $this->drsService = $drsService;
        $this->trackingService = $trackingService;
    }

    protected function getSetting(string $key, $default = false)
    {
        $setting = SystemSetting::where('setting_key', $key)->first();
        if (!$setting) return $default;
        
        if (strtolower($setting->setting_value) === 'true') return true;
        if (strtolower($setting->setting_value) === 'false') return false;
        
        return $setting->setting_value;
    }

    public function generateOtp(Shipment $shipment): string
    {
        if ($shipment->is_rto) {
            throw ValidationException::withMessages(['pod' => 'RTO shipments cannot use standard POD flow.']);
        }

        if ($shipment->status?->code === ShipmentStatus::DELIVERED->value) {
            throw ValidationException::withMessages(['pod' => 'Shipment is already delivered.']);
        }

        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = (int) $this->getSetting('pod_otp_expiry_minutes', 10);

        $shipment->update([
            'delivery_otp_hash' => Hash::make($otp),
            'otp_generated_at' => now(),
            'otp_expires_at' => now()->addMinutes($expiryMinutes),
            'otp_verified_at' => null, // Reset if regenerating
        ]);

        // Logic to send SMS/Email would go here
        
        return $otp;
    }

    public function verifyOtp(Shipment $shipment, string $otp): bool
    {
        if ($shipment->is_rto) {
            throw ValidationException::withMessages(['pod' => 'RTO shipments cannot use standard POD flow.']);
        }

        if (!$shipment->delivery_otp_hash) {
            throw ValidationException::withMessages(['otp' => 'No OTP was generated for this shipment.']);
        }

        if ($shipment->otp_verified_at) {
            throw ValidationException::withMessages(['otp' => 'OTP is already verified.']);
        }

        if (now()->greaterThan($shipment->otp_expires_at)) {
            throw ValidationException::withMessages(['otp' => 'OTP has expired.']);
        }

        if (!Hash::check($otp, $shipment->delivery_otp_hash)) {
            throw ValidationException::withMessages(['otp' => 'Invalid OTP provided.']);
        }

        $shipment->update([
            'otp_verified_at' => now(),
        ]);

        $this->trackingService->addTrackingUpdate(
            $shipment->id,
            $shipment->status_id,
            null,
            'OTP Verified'
        );

        return true;
    }

    public function completeDelivery(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
            // Lock for concurrent updates
            $shipment = Shipment::where('id', $shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->is_rto) {
                throw ValidationException::withMessages(['pod' => 'RTO shipments cannot use standard POD flow.']);
            }

            if ($shipment->status?->code === ShipmentStatus::DELIVERED->value) {
                throw ValidationException::withMessages(['pod' => 'Delivered shipments cannot be delivered again.']);
            }

            $requireOtp = $this->getSetting('pod_require_otp', true);
            $requireSignature = $this->getSetting('pod_require_signature', false);
            $requirePhoto = $this->getSetting('pod_require_photo', false);

            if ($requireOtp && !$shipment->otp_verified_at) {
                // If override is provided and allowed by role we could bypass, but standard requires OTP verified.
                if (($data['delivery_proof_type'] ?? '') !== 'MANUAL_OVERRIDE') {
                    throw ValidationException::withMessages(['otp' => 'OTP verification is required before delivery.']);
                }
            }

            if ($requireSignature && empty($data['signature_path'])) {
                if (($data['delivery_proof_type'] ?? '') !== 'MANUAL_OVERRIDE') {
                    throw ValidationException::withMessages(['signature' => 'Delivery signature is required.']);
                }
            }

            if ($requirePhoto && empty($data['photo_path'])) {
                if (($data['delivery_proof_type'] ?? '') !== 'MANUAL_OVERRIDE') {
                    throw ValidationException::withMessages(['photo' => 'Delivery photo is required.']);
                }
            }

            $deliveredStatusId = LkpStatus::where('code', ShipmentStatus::DELIVERED->value)->value('id');

            $shipment->update([
                'status_id' => $deliveredStatusId,
                'delivered_at' => now(),
                'signature_path' => $data['signature_path'] ?? null,
                'photo_path' => $data['photo_path'] ?? null,
                'delivery_latitude' => $data['delivery_latitude'] ?? null,
                'delivery_longitude' => $data['delivery_longitude'] ?? null,
                'gps_accuracy' => $data['gps_accuracy'] ?? null,
                'delivery_proof_type' => $data['delivery_proof_type'] ?? 'OTP',
            ]);

            $this->trackingService->addTrackingUpdate(
                $shipment->id,
                $deliveredStatusId,
                null,
                'Shipment Delivered'
            );

            // Fetch active DRS to recalculate metrics
            $activeDrs = $shipment->deliveryRunSheets()
                ->whereIn('delivery_run_sheets.status', ['dispatched'])
                ->first();

            if ($activeDrs) {
                $this->drsService->recalculateMetrics($activeDrs);
            }

            return $shipment;
        });
    }

    public function generatePodPdf(Shipment $shipment): \Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView('pdf.pod', [
            'shipment' => $shipment,
        ]);

        $shipment->update([
            'pod_generated_at' => now(),
        ]);

        $this->trackingService->addTrackingUpdate(
            $shipment->id,
            $shipment->status_id,
            null,
            'POD Generated'
        );

        return $pdf;
    }
}
