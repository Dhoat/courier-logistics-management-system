@extends('layouts.public')

@section('title', 'Courier - Reliable Domestic & International Shipping')
@section('meta_description', 'Track your shipments instantly. Courier offers premium domestic express, surface cargo, and air freight logistics solutions.')

@section('content')
    <!-- Hero Section -->
    <section class="hero-section text-center">
        <div class="container py-5">
            <h1 class="display-4 fw-bold mb-4">Delivering Your Promises on Time</h1>
            <p class="lead mb-5">Enterprise-grade logistics network spanning thousands of pin codes.</p>
        </div>
    </section>

    <!-- Tracking Search Box -->
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="tracking-box text-center">
                    <h3 class="mb-4">Track Your Shipment</h3>
                    <form action="{{ route('tracking') }}" method="GET" class="d-flex shadow-sm">
                        <input type="text" name="awb" class="form-control form-control-lg border-primary rounded-end-0" placeholder="Enter AWB Number..." required>
                        <button type="submit" class="btn btn-primary btn-lg rounded-start-0 px-4">
                            <i class="bi bi-search me-2"></i>Track
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Services Overview -->
    <section class="container py-5 mt-5">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Our Premium Services</h2>
            <p class="text-muted">Tailored logistics solutions for every business need.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="display-4 text-primary mb-3"><i class="bi bi-truck"></i></div>
                    <h4>Domestic Express</h4>
                    <p class="text-muted">Fast, reliable nationwide delivery for urgent documents and parcels.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="display-4 text-primary mb-3"><i class="bi bi-airplane"></i></div>
                    <h4>Air Cargo</h4>
                    <p class="text-muted">Priority air freight solutions for time-sensitive, high-value shipments.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="display-4 text-primary mb-3"><i class="bi bi-boxes"></i></div>
                    <h4>Surface Cargo</h4>
                    <p class="text-muted">Cost-effective road transport network for heavy and bulk shipments.</p>
                </div>
            </div>
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('services') }}" class="btn btn-outline-primary btn-lg">View All Services</a>
        </div>
    </section>

    <!-- Network Statistics -->
    <section class="bg-light py-5">
        <div class="container text-center">
            <div class="row">
                <div class="col-md-3 mb-4 mb-md-0">
                    <h2 class="display-4 fw-bold text-primary">500+</h2>
                    <p class="lead text-muted">Branches</p>
                </div>
                <div class="col-md-3 mb-4 mb-md-0">
                    <h2 class="display-4 fw-bold text-primary">50+</h2>
                    <p class="lead text-muted">Major Hubs</p>
                </div>
                <div class="col-md-3 mb-4 mb-md-0">
                    <h2 class="display-4 fw-bold text-primary">10k+</h2>
                    <p class="lead text-muted">Pin Codes</p>
                </div>
                <div class="col-md-3">
                    <h2 class="display-4 fw-bold text-primary">99%</h2>
                    <p class="lead text-muted">On-Time Delivery</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="container py-5 my-4 text-center">
        <h2 class="fw-bold mb-4">Ready to optimize your supply chain?</h2>
        <p class="lead text-muted mb-5">Partner with us for reliable corporate logistics and seamless integrations.</p>
        <a href="{{ route('contact') }}" class="btn btn-primary btn-lg px-5 me-3">Contact Sales</a>
        <a href="{{ route('franchise') }}" class="btn btn-outline-dark btn-lg px-5">Become a Partner</a>
    </section>
@endsection
