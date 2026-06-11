@extends('layouts.public')

@section('title', 'Our Network - Courier')
@section('meta_description', 'View our vast logistics network including processing hubs and delivery branches.')

@section('content')
<div class="bg-light py-5">
    <div class="container text-center">
        <h1 class="fw-bold">Our Network</h1>
        <p class="lead text-muted">A rapidly expanding footprint across the nation.</p>
    </div>
</div>

<div class="container py-5 text-center">
    <div class="row align-items-center">
        <div class="col-md-6 mb-5 mb-md-0">
            <i class="bi bi-diagram-3 display-1 text-primary"></i>
            <h3 class="fw-bold mt-4">Hub & Spoke Model</h3>
            <p class="text-muted">We utilize an advanced Hub & Spoke architecture. Central processing hubs sort incoming freight from local branches, consolidating them into sealed bags and manifests for secure, high-volume transit.</p>
        </div>
        <div class="col-md-6">
            <div class="row g-3">
                <div class="col-6">
                    <div class="bg-white border rounded p-4 shadow-sm">
                        <h2 class="fw-bold text-primary">5+</h2>
                        <span class="text-muted">National Zones</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-white border rounded p-4 shadow-sm">
                        <h2 class="fw-bold text-primary">50+</h2>
                        <span class="text-muted">Processing Hubs</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-white border rounded p-4 shadow-sm">
                        <h2 class="fw-bold text-primary">500+</h2>
                        <span class="text-muted">Local Branches</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-white border rounded p-4 shadow-sm">
                        <h2 class="fw-bold text-primary">10k+</h2>
                        <span class="text-muted">Pin Codes</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
