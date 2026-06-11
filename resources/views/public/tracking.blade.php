@extends('layouts.tracking')

@section('title', 'Track Shipment - Operations Portal')

@section('content')
<!-- Search Section -->
<div class="py-5" style="background: rgba(255, 255, 255, 0.02); border-bottom: 1px solid rgba(255, 255, 255, 0.05); margin-top: -3rem;">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-md-8 col-lg-6">
                <h2 class="fw-bold mb-3 text-white">Track Your Shipment</h2>
                <p class="text-muted mb-4">Enter your Air Waybill (AWB) number to retrieve real-time status updates.</p>
                <form action="{{ route('tracking') }}" method="GET" class="d-flex shadow-sm">
                    <input type="text" name="awb" value="{{ $awbNumber ?? '' }}" class="form-control form-control-lg border-primary rounded-end-0 bg-dark text-white" placeholder="Enter AWB Number..." style="border-color: rgba(13, 110, 253, 0.5) !important;" required>
                    <button type="submit" class="btn btn-primary btn-lg rounded-start-0 px-4 btn-glow-primary">
                        <i class="bi bi-search me-2"></i>Track
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Results Section -->
<div class="container py-5">
    @if($searched)
        @if($trackingData)
            <div class="row">
                <!-- Shipment Summary Card -->
                <div class="col-md-4 mb-4">
                    <div class="card bg-dark bg-opacity-50 text-white border-0 shadow-sm" style="border: 1px solid rgba(255, 255, 255, 0.08) !important; border-radius: 12px;">
                        <div class="card-header border-0 py-3" style="background: rgba(13, 110, 253, 0.1); border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-info-circle me-2 text-primary"></i>Shipment Details</h5>
                        </div>
                        <div class="card-body py-2">
                            <ul class="list-group list-group-flush bg-transparent">
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-secondary border-opacity-25 px-0">
                                    <span class="text-secondary">AWB Number</span>
                                    <span class="fw-bold text-white">{{ $trackingData['awb_number'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-secondary border-opacity-25 px-0">
                                    <span class="text-secondary">Current Status</span>
                                    <span class="badge bg-{{ $trackingData['current_status'] == 'Delivered' ? 'success' : 'primary' }} rounded-pill px-3 py-2">{{ $trackingData['current_status'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-secondary border-opacity-25 px-0">
                                    <span class="text-secondary">Origin</span>
                                    <span class="fw-bold text-white">{{ $trackingData['origin'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-secondary border-opacity-25 px-0">
                                    <span class="text-secondary">Destination</span>
                                    <span class="fw-bold text-white">{{ $trackingData['destination'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-secondary border-opacity-25 px-0">
                                    <span class="text-secondary">Booking Date</span>
                                    <span class="fw-bold text-white">{{ $trackingData['booking_date'] }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent border-0 px-0">
                                    <span class="text-secondary">Expected Delivery</span>
                                    <span class="fw-bold text-white">{{ $trackingData['expected_delivery'] }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Timeline Timeline Card -->
                <div class="col-md-8">
                    <div class="card bg-dark bg-opacity-50 text-white border-0 shadow-sm" style="border: 1px solid rgba(255, 255, 255, 0.08) !important; border-radius: 12px;">
                        <div class="card-header border-0 py-3 bg-transparent" style="border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Tracking Timeline</h5>
                        </div>
                        <div class="card-body">
                            @if(count($trackingData['timeline']) > 0)
                                <div class="position-relative mt-3 ms-2" style="border-left: 2px dashed rgba(255, 255, 255, 0.15); margin-left: 20px;">
                                    @foreach($trackingData['timeline'] as $index => $history)
                                        <div class="mb-4 position-relative" style="padding-left: 35px;">
                                            <!-- Timeline Dot -->
                                            <div class="position-absolute rounded-circle" style="left: -11px; top: 2px; width: 20px; height: 20px; background: {{ $index === 0 ? '#0d6efd' : '#2a2f3a' }}; border: 4px solid #0b0f19; box-shadow: 0 0 10px {{ $index === 0 ? 'rgba(13, 110, 253, 0.6)' : 'transparent' }};"></div>
                                            
                                            <h6 class="fw-bold mb-1 {{ $index === 0 ? 'text-primary' : 'text-white' }}">{{ $history['status'] }}</h6>
                                            <p class="mb-1 text-secondary" style="font-size: 0.95rem;">
                                                <i class="bi bi-geo-alt-fill text-muted me-1" style="font-size: 0.85rem;"></i>{{ $history['location'] }} 
                                                @if(!empty($history['remarks']))
                                                    <span class="d-block text-muted small mt-1"><i class="bi bi-arrow-right-short"></i> {{ $history['remarks'] }}</span>
                                                @endif
                                            </p>
                                            <small class="text-muted"><i class="bi bi-calendar3 me-1" style="font-size: 0.8rem;"></i>{{ $history['date'] }}</small>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <i class="bi bi-clock-history display-4 text-secondary mb-3 d-block"></i>
                                    <p class="text-secondary">No tracking events recorded yet. Please check back later.</p>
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
                    <div class="p-5 glass-card bg-dark bg-opacity-25" style="border-radius: 16px;">
                        <i class="bi bi-search display-1 text-danger mb-4 d-block" style="filter: drop-shadow(0 0 15px rgba(220, 53, 69, 0.3));"></i>
                        <h3 class="fw-bold text-white mb-2">Shipment Not Found</h3>
                        <p class="text-muted mb-4">We couldn't find any tracking information for AWB <strong>{{ $awbNumber }}</strong>.</p>
                        <p class="small text-secondary mb-4">Please verify the tracking number and try again, or check the shipment credentials with the sender.</p>
                        <a href="mailto:support@courier.com?subject=AWB%20Inquiry%20{{ $awbNumber }}" class="btn btn-outline-light px-4 py-2">
                            <i class="bi bi-envelope me-2"></i>Contact Support
                        </a>
                    </div>
                </div>
            </div>
        @endif
    @else
        <!-- Initial State (Before search) -->
        <div class="row text-center py-5">
            <div class="col-md-4 mb-4">
                <div class="p-3">
                    <i class="bi bi-shield-check display-4 text-primary mb-3 d-block" style="filter: drop-shadow(0 0 10px rgba(13, 110, 253, 0.2));"></i>
                    <h5 class="text-white">Secure Tracking</h5>
                    <p class="text-secondary" style="font-size: 0.9rem;">Real-time cryptographically secure verification of shipment milestones.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="p-3">
                    <i class="bi bi-geo-alt display-4 text-primary mb-3 d-block" style="filter: drop-shadow(0 0 10px rgba(13, 110, 253, 0.2));"></i>
                    <h5 class="text-white">Live Location</h5>
                    <p class="text-secondary" style="font-size: 0.9rem;">Know exactly which hub, warehouse, or courier branch holds your parcel.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="p-3">
                    <i class="bi bi-bell display-4 text-primary mb-3 d-block" style="filter: drop-shadow(0 0 10px rgba(13, 110, 253, 0.2));"></i>
                    <h5 class="text-white">Status Updates</h5>
                    <p class="text-secondary" style="font-size: 0.9rem;">Detailed chronology of scans from pickup dispatch to delivery POD verification.</p>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
