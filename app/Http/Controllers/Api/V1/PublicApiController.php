<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\TrackingPublicService;
use App\Services\ContactService;
use App\Services\FranchiseService;
use App\Services\CareerService;
use App\Http\Requests\Api\V1\ContactRequest;
use App\Http\Requests\Api\V1\FranchiseRequest;
use App\Http\Requests\Api\V1\CareerRequest;
use App\Http\Resources\Api\V1\TrackingResource;

class PublicApiController extends Controller
{
    use ApiResponse;

    public function track(string $awb, TrackingPublicService $service)
    {
        $trackingData = $service->trackShipment($awb);

        if (!$trackingData) {
            return $this->error('Shipment not found or tracking is unavailable for this AWB.', 404);
        }

        return $this->success(new TrackingResource($trackingData), 'Tracking data retrieved successfully.');
    }

    public function contact(ContactRequest $request, ContactService $service)
    {
        $message = $service->storeMessage($request->validated());
        return $this->success(null, 'Contact message submitted successfully.', 201);
    }

    public function franchise(FranchiseRequest $request, FranchiseService $service)
    {
        $application = $service->storeApplication($request->validated());
        return $this->success(null, 'Franchise application submitted successfully.', 201);
    }

    public function careers(CareerRequest $request, CareerService $service)
    {
        $application = $service->storeApplication($request->validated(), $request->file('resume'));
        return $this->success(null, 'Career application submitted successfully.', 201);
    }
}
