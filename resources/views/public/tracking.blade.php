@extends('layouts.public')

@section('title', 'Track Shipment - Courier')
@section('meta_description', 'Real-time tracking for your Courier shipments.')

@section('content')
<div class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h2 class="fw-bold mb-4">Track Your Shipment</h2>
                <form action="{{ route('tracking') }}" method="GET" class="d-flex shadow-sm">
                    <input type="text" name="awb" value="{{ $awbNumber ?? '' }}" class="form-control form-control-lg border-primary rounded-end-0" placeholder="Enter AWB Number..." required>
                    <button type="submit" class="btn btn-primary btn-lg rounded-start-0 px-4">
                        <i class="bi bi-search me-2"></i>Track
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    @if($searched)
        @if($trackingData)
            <div class="row">
                <!-- Shipment Summary -->
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Shipment Details</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">AWB Number</span>
                                    <span class="fw-bold">{{ $trackingData['awb_number'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Current Status</span>
                                    <span class="badge bg-{{ $trackingData['current_status'] == 'Delivered' ? 'success' : 'primary' }} rounded-pill">{{ $trackingData['current_status'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Origin</span>
                                    <span class="fw-bold">{{ $trackingData['origin'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Destination</span>
                                    <span class="fw-bold">{{ $trackingData['destination'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Booking Date</span>
                                    <span class="fw-bold">{{ $trackingData['booking_date'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Expected Delivery</span>
                                    <span class="fw-bold">{{ $trackingData['expected_delivery'] }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Timeline -->
                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                            <h5 class="mb-0 fw-bold">Tracking Timeline</h5>
                        </div>
                        <div class="card-body">
                            @if(count($trackingData['timeline']) > 0)
                                <div class="position-relative mt-4" style="border-left: 2px solid #e9ecef; margin-left: 20px;">
                                    @foreach($trackingData['timeline'] as $index => $history)
                                        <div class="mb-4 position-relative" style="padding-left: 30px;">
                                            <div class="position-absolute" style="left: -11px; top: 0; width: 20px; height: 20px; border-radius: 50%; background: {{ $index === 0 ? 'var(--primary-color)' : '#e9ecef' }}; border: 4px solid white; box-shadow: 0 0 0 1px {{ $index === 0 ? 'var(--primary-color)' : '#ced4da' }};"></div>
                                            <h6 class="fw-bold mb-1 {{ $index === 0 ? 'text-primary' : '' }}">{{ $history['status'] }}</h6>
                                            <p class="mb-1 text-muted">{{ $history['location'] }} <br> <small>{{ $history['remarks'] }}</small></p>
                                            <small class="text-secondary"><i class="bi bi-clock me-1"></i>{{ $history['date'] }}</small>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <i class="bi bi-clock-history display-4 text-muted mb-3 d-block"></i>
                                    <p class="text-muted">No tracking events recorded yet. Please check back later.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- No Tracking Found State -->
            <div class="row justify-content-center">
                <div class="col-md-6 text-center py-5">
                    <i class="bi bi-box-seam display-1 text-muted mb-3 d-block"></i>
                    <h3 class="fw-bold">Shipment Not Found</h3>
                    <p class="text-muted mb-4">We couldn't find any tracking information for AWB <strong>{{ $awbNumber }}</strong>.</p>
                    <p class="small text-muted">Please verify the tracking number and try again, or it may take up to 24 hours for new shipments to appear in our system.</p>
                    <a href="{{ route('contact') }}" class="btn btn-outline-primary mt-3">Contact Support</a>
                </div>
            </div>
        @endif
    @else
        <!-- Initial State (Before search) -->
        <div class="row text-center py-5">
            <div class="col-md-4 mb-4">
                <i class="bi bi-shield-check display-4 text-primary mb-3"></i>
                <h5>Secure Tracking</h5>
                <p class="text-muted">Real-time visibility into your shipments.</p>
            </div>
            <div class="col-md-4 mb-4">
                <i class="bi bi-geo-alt display-4 text-primary mb-3"></i>
                <h5>Live Location</h5>
                <p class="text-muted">Know exactly where your package is.</p>
            </div>
            <div class="col-md-4">
                <i class="bi bi-bell display-4 text-primary mb-3"></i>
                <h5>Status Updates</h5>
                <p class="text-muted">Get detailed timeline progression.</p>
            </div>
        </div>
    @endif
</div>
@endsection
