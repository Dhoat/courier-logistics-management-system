@extends('layouts.tracking')

@section('title', 'Operations Portal - Courier Management Software')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5 text-center">
            <div class="glass-card">
                <!-- Glowing Shield Icon -->
                <div class="mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-circle" style="width: 80px; height: 80px; box-shadow: 0 0 30px rgba(13, 110, 253, 0.2);">
                        <i class="bi bi-shield-lock-fill text-primary" style="font-size: 2.5rem; filter: drop-shadow(0 0 10px rgba(13, 110, 253, 0.4));"></i>
                    </span>
                </div>

                <h1 class="h3 fw-bold mb-2 text-white" style="letter-spacing: 0.5px;">OPERATIONS PORTAL</h1>
                <p class="text-muted mb-4 px-2" style="font-size: 0.95rem;">
                    This system is restricted to authorized logistics personnel, drivers, hubs, and administrators.
                </p>

                <div class="d-grid gap-3">
                    <a href="{{ url('/admin') }}" class="btn btn-glow-primary py-3">
                        <i class="bi bi-door-open me-2"></i>Access Administrative Dashboard
                    </a>
                    
                    <div class="d-flex align-items-center my-2">
                        <hr class="flex-grow-1 border-secondary border-opacity-25">
                        <span class="mx-3 text-secondary" style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">or</span>
                        <hr class="flex-grow-1 border-secondary border-opacity-25">
                    </div>

                    <a href="{{ url('/tracking') }}" class="btn btn-glow-outline py-3">
                        <i class="bi bi-search me-2"></i>Track a Shipment AWB
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
