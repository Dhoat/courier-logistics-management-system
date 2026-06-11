@extends('layouts.public')

@section('title', 'Services - Courier')
@section('meta_description', 'Explore our logistics services: Domestic Express, Air Cargo, Surface Cargo, Reverse Logistics, and Corporate Solutions.')

@section('content')
<div class="bg-primary text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold">Our Services</h1>
        <p class="lead">Comprehensive logistics solutions tailored for modern business.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <!-- Domestic Express -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-5">
                    <i class="bi bi-lightning-charge display-4 text-primary mb-3 d-block"></i>
                    <h3 class="fw-bold">Domestic Express</h3>
                    <p class="text-muted mb-4">Time-critical nationwide delivery for documents and small parcels. Includes next-day delivery options across all major metro cities.</p>
                    <ul class="list-unstyled text-muted">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i> Door-to-door pickup & delivery</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i> Real-time tracking</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Air Cargo -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-5">
                    <i class="bi bi-airplane display-4 text-primary mb-3 d-block"></i>
                    <h3 class="fw-bold">Air Cargo</h3>
                    <p class="text-muted mb-4">Premium air freight solutions for high-value or highly urgent bulk shipments, prioritizing speed above all else.</p>
                    <ul class="list-unstyled text-muted">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i> Airport-to-Airport & Door-to-Door</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i> Dedicated charter support</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Surface Cargo -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-truck display-5 text-primary mb-3 d-block"></i>
                    <h4 class="fw-bold">Surface Cargo</h4>
                    <p class="text-muted">Cost-effective B2B road transport network for heavy and bulky shipments requiring safe transit.</p>
                </div>
            </div>
        </div>

        <!-- Reverse Logistics -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-arrow-return-left display-5 text-primary mb-3 d-block"></i>
                    <h4 class="fw-bold">Reverse Logistics</h4>
                    <p class="text-muted">Seamless product returns management for e-commerce platforms and retail businesses.</p>
                </div>
            </div>
        </div>

        <!-- Corporate Solutions -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-briefcase display-5 text-primary mb-3 d-block"></i>
                    <h4 class="fw-bold">Corporate Solutions</h4>
                    <p class="text-muted">Customized API integrations, dedicated account managers, and bulk monthly invoicing.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
