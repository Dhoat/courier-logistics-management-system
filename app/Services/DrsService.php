<?php

namespace App\Services;

use App\Models\DeliveryRunSheet;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DrsService
{
    /**
     * Format: DRS-YYYYMMDD-000001
     */
    public function generateDrsNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "DRS-{$date}-";
        
        $lastDrs = DeliveryRunSheet::where('drs_number', 'like', "{$prefix}%")
            ->orderBy('drs_number', 'desc')
            ->first();

        if (!$lastDrs) {
            return $prefix . '000001';
        }

        $lastSequence = (int) substr($lastDrs->drs_number, -6);
        return $prefix . str_pad($lastSequence + 1, 6, '0', STR_PAD_LEFT);
    }

    public function createDrs(array $data): DeliveryRunSheet
    {
        $data['drs_number'] = $this->generateDrsNumber();
        $data['status'] = 'draft';

        // Dual-Key Write Enforcement
        if (isset($data['driver_id']) && !isset($data['driver_uuid'])) {
            $data['driver_uuid'] = \App\Models\Driver::where('legacy_user_id', $data['driver_id'])->value('id');
        } elseif (isset($data['driver_uuid']) && !isset($data['driver_id'])) {
            $data['driver_id'] = \App\Models\Driver::where('id', $data['driver_uuid'])->value('legacy_user_id');
        }
        
        $driver = null;
        if (isset($data['driver_uuid'])) {
            $driver = \App\Models\Driver::find($data['driver_uuid']);
        } elseif (isset($data['driver_id'])) {
            $driver = \App\Models\Driver::where('legacy_user_id', $data['driver_id'])->first();
        }

        if ($driver) {
            if ($driver->status === 'SUSPENDED') {
                throw new \Exception("Cannot assign a DRS to a suspended driver.");
            }
            if (!$driver->kyc_verified_at) {
                throw new \Exception("Cannot assign a DRS to a driver with unverified KYC.");
            }
        }
        
        return DeliveryRunSheet::create($data);
    }

    public function recalculateMetrics(DeliveryRunSheet $drs): void
    {
        $metrics = [
            'delivered_count' => 0,
            'undelivered_count' => 0,
            'rto_count' => 0,
            'pending_count' => 0,
        ];

        $shipments = $drs->shipments()->with('status')->get();
        $metrics['total_shipments'] = $shipments->count();

        foreach ($shipments as $shipment) {
            $statusCode = strtoupper($shipment->status?->code ?? '');
            
            if ($statusCode === 'DELIVERED') {
                $metrics['delivered_count']++;
            } elseif ($statusCode === 'NDR') {
                $metrics['undelivered_count']++;
            } elseif ($statusCode === 'RTO') {
                $metrics['rto_count']++;
            } else {
                $metrics['pending_count']++;
            }
        }

        $drs->update($metrics);
    }

    public function assignShipments(DeliveryRunSheet $drs, array $shipmentsData): void
    {
        DB::transaction(function () use ($drs, $shipmentsData) {
            foreach ($shipmentsData as $data) {
                $shipmentId = is_array($data) ? $data['shipment_id'] : $data;
                $sequence = is_array($data) ? ($data['sequence_number'] ?? 0) : 0;
                
                $shipment = Shipment::with('status')->findOrFail($shipmentId);

                // Validation Rule 1: Not already assigned to an active DRS
                $activeAssignment = DB::table('drs_shipments')
                    ->join('delivery_run_sheets', 'drs_shipments.delivery_run_sheet_id', '=', 'delivery_run_sheets.id')
                    ->where('drs_shipments.shipment_id', $shipmentId)
                    ->whereIn('delivery_run_sheets.status', ['draft', 'dispatched'])
                    ->exists();

                if ($activeAssignment) {
                    throw new \Exception("Shipment {$shipment->awb_number} is already assigned to an active DRS.");
                }

                // Validation Rule 2: Strict Allowlist
                $statusName = strtoupper($shipment->status?->name ?? '');
                $allowed = ['READY FOR DELIVERY', 'AT DESTINATION BRANCH'];
                
                if (!in_array($statusName, $allowed)) {
                    throw new \Exception("Shipment {$shipment->awb_number} has an invalid status: {$statusName}. Must be Ready For Delivery or At Destination Branch.");
                }

                $drs->shipments()->attach($shipmentId, [
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'sequence_number' => $sequence
                ]);
            }
            
            $this->recalculateMetrics($drs);
        });
    }

    public function dispatchDrs(DeliveryRunSheet $drs): void
    {
        if ($drs->status !== 'draft') {
            throw new \Exception("Only draft DRS can be dispatched.");
        }

        if ($drs->shipments()->count() === 0) {
            throw new \Exception("Cannot dispatch an empty DRS.");
        }

        $driver = $drs->resolved_driver;
        
        if ($driver instanceof \App\Models\Driver) {
            if ($driver->status === 'SUSPENDED') {
                throw new \Exception("Driver is suspended and cannot be dispatched.");
            }
            if (!$driver->kyc_verified_at) {
                throw new \Exception("Driver KYC is not verified.");
            }
            if (!$driver->license_verified_at || ($driver->license_expiry && $driver->license_expiry < now())) {
                throw new \Exception("Driver license is invalid or expired.");
            }
            if ($driver->status === 'BUSY') {
                throw new \Exception("Driver is already busy with another assignment.");
            }
        }

        DB::transaction(function () use ($drs, $driver) {
            $drs->update(['status' => 'dispatched']);

            // Update shipment statuses
            $statusId = \App\Models\LkpStatus::where('code', 'OOD')->value('id') 
                ?? \App\Models\LkpStatus::firstOrCreate(['code' => 'OOD'], ['name' => 'Out for Delivery', 'type' => 'GENERAL'])->id;

            foreach ($drs->shipments as $shipment) {
                $shipment->update([
                    'status_id' => $statusId,
                    'assigned_driver_id' => $drs->driver_id
                ]);
                
                $driverName = $driver ? $driver->name : 'Unknown';
                
                TrackingHistory::create([
                    'shipment_id' => $shipment->id,
                    'status_id' => $statusId,
                    'remarks' => "Assigned to driver: {$driverName}",
                    'updated_by' => Auth::id() ?? User::first()->id ?? null,
                ]);
            }
            
            if ($driver instanceof \App\Models\Driver) {
                app(\App\Services\DriverStateMachineService::class)->transition($driver, 'BUSY');
            }
            
            $this->recalculateMetrics($drs);
        });
    }

    public function closeDrs(DeliveryRunSheet $drs): void
    {
        if ($drs->status !== 'dispatched') {
            throw new \Exception("Only dispatched DRS can be closed.");
        }

        $this->recalculateMetrics($drs);
        $drs->refresh(); // Load the freshly calculated metrics

        if ($drs->pending_count > 0) {
            throw new \Exception("Cannot close DRS. {$drs->pending_count} shipments are still pending final status.");
        }

        $drs->update(['status' => 'closed']);
    }
}
