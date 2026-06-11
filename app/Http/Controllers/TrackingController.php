<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\TrackingPublicService;

class TrackingController extends Controller
{
    public function index(Request $request, TrackingPublicService $service)
    {
        $awbNumber = $request->query('awb');
        $trackingData = null;
        $searched = false;

        if ($awbNumber) {
            $searched = true;
            $trackingData = $service->trackShipment($awbNumber);
        }

        return view('public.tracking', compact('awbNumber', 'trackingData', 'searched'));
    }
}
