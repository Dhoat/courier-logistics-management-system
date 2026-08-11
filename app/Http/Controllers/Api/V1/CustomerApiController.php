<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\Invoice;
use App\Services\ShipmentService;
use App\Services\PickupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerApiController extends Controller
{
    /**
     * Authenticate customer and issue Sanctum token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $customer = Customer::where('email', $request->email)->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials provided.'
            ], 401);
        }

        $token = $customer->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'mobile' => $customer->mobile,
                    'customer_type' => $customer->customer_type
                ]
            ]
        ]);
    }

    /**
     * Register a new customer.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:customers,email',
            'password' => 'required|string|min:6',
            'mobile' => 'required|string|max:20',
        ]);

        $customer = Customer::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'mobile' => $request->mobile,
            'customer_type' => 'Retail',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Registration successful! You can now log in.',
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
            ]
        ], 201);
    }

    /**
     * Fetch shipments history for the logged-in customer.
     */
    public function shipments(Request $request)
    {
        $customer = $request->user();
        if (!$customer instanceof Customer) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $shipments = Shipment::where('sender_id', $customer->id)
            ->with('status')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Shipments retrieved successfully.',
            'data' => $shipments->map(function ($s) {
                return [
                    'id' => $s->id,
                    'awb_number' => $s->awb_number,
                    'receiver_name' => $s->receiver_name,
                    'destination' => $s->receiver_address,
                    'weight' => $s->weight . ' ' . ($s->weight_unit->value ?? 'KG'),
                    'status' => $s->status?->code ?? 'BOOKED',
                    'amount' => '₹' . number_format($s->total_charges, 2)
                ];
            })
        ]);
    }

    /**
     * Fetch invoices for the logged-in customer.
     */
    public function invoices(Request $request)
    {
        $customer = $request->user();
        if (!$customer instanceof Customer) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $invoices = Invoice::where('customer_id', $customer->id)
            ->with('status')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Invoices retrieved successfully.',
            'data' => $invoices->map(function ($inv) {
                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'billing_period' => ($inv->billing_period_from?->toDateString() ?? '') . ' - ' . ($inv->billing_period_to?->toDateString() ?? ''),
                    'amount' => '₹' . number_format($inv->total_amount, 2),
                    'status' => $inv->status?->code ?? 'PAID',
                    'generated_at' => $inv->generated_at?->toDateString() ?? ''
                ];
            })
        ]);
    }

    /**
     * Public and authenticated pickup request creation.
     */
    public function pickupRequest(Request $request, ShipmentService $shipmentService, PickupService $pickupService)
    {
        $request->validate([
            'receiver_name' => 'required|string|max:255',
            'receiver_phone' => 'required|string|max:20',
            'destination_city' => 'required|string|max:255',
            'weight' => 'required|numeric|min:0.1',
            'pickup_address' => 'required|string',
        ]);

        try {
            $originBranch = \App\Models\Branch::first();
            if (!$originBranch) {
                throw new \Exception('No origin branches configured in CRM.');
            }

            $destinationBranch = \App\Models\Branch::whereHas('city', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->destination_city . '%');
            })->first() ?? $originBranch;

            $parcelType = \App\Models\LkpParcelType::first();
            if (!$parcelType) {
                throw new \Exception('No parcel types configured in CRM.');
            }

            $shipmentData = [
                'receiver_name' => $request->receiver_name,
                'receiver_phone' => $request->receiver_phone,
                'receiver_address' => $request->pickup_address,
                'origin_branch_id' => $originBranch->id,
                'destination_branch_id' => $destinationBranch->id,
                'parcel_type_id' => $parcelType->id,
                'weight' => $request->weight,
                'weight_unit' => \App\Enums\WeightUnit::KG->value,
                'booking_source' => \App\Enums\BookingSource::PUBLIC_WEBSITE->value,
                'charges' => 100.00,
                'total_charges' => 100.00,
            ];

            // Resolve customer from sanctum token if present
            $customer = auth('sanctum')->user();
            if ($customer && $customer instanceof Customer) {
                $shipmentData['sender_id'] = $customer->id;
                $shipmentData['sender_type'] = \App\Enums\SenderType::REGISTERED->value;
            } else {
                $shipmentData['sender_type'] = \App\Enums\SenderType::WALK_IN->value;
                $shipmentData['sender_name_snapshot'] = 'Public Guest Booking';
                $shipmentData['sender_phone_snapshot'] = $request->receiver_phone;
            }

            $shipment = $shipmentService->createShipment($shipmentData);
            $pickup = $pickupService->createPickupRequest($shipment->id);

            $pickup->update([
                'pickup_address_snapshot' => $request->pickup_address,
                'contact_name' => ($customer && $customer instanceof Customer) ? $customer->name : 'Public Guest',
                'contact_phone' => ($customer && $customer instanceof Customer) ? $customer->mobile : $request->receiver_phone,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pickup request booked successfully.',
                'data' => [
                    'awb_number' => $shipment->awb_number,
                    'pickup_request_id' => $pickup->id,
                    'status' => $pickup->status,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pickup request booking failed: ' . $e->getMessage()
            ], 400);
        }
    }
}
