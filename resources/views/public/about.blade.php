@extends('layouts.public')

@section('title', 'About Us - Courier')
@section('meta_description', 'Learn about Courier, our mission, vision, and logistics infrastructure.')

@section('content')
<div class="bg-light py-5">
    <div class="container text-center">
        <h1 class="fw-bold">About Us</h1>
        <p class="lead text-muted">Building the future of logistics infrastructure.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row align-items-center mb-5">
        <div class="col-md-6 mb-4 mb-md-0">
            <h3 class="fw-bold mb-3">Our Mission</h3>
            <p class="text-muted">To provide seamless, highly reliable, and deeply integrated logistics networks that empower businesses to scale locally and globally without worrying about supply chain bottlenecks.</p>
        </div>
        <div class="col-md-6">
            <div class="bg-light p-5 rounded text-center">
                <i class="bi bi-globe display-1 text-primary"></i>
            </div>
        </div>
    </div>
    <div class="row text-center mt-5">
        <div class="col-12"><h3 class="fw-bold mb-4">Core Values</h3></div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <i class="bi bi-speedometer2 display-4 text-primary mb-3"></i>
                <h5>Speed</h5>
                <p class="text-muted small">Optimized routing for the fastest possible deliveries.</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <i class="bi bi-shield-lock display-4 text-primary mb-3"></i>
                <h5>Security</h5>
                <p class="text-muted small">Strict chain of custody and tamper-evident sealed bags.</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <i class="bi bi-people display-4 text-primary mb-3"></i>
                <h5>Reliability</h5>
                <p class="text-muted small">A workforce dedicated to fulfilling promises, rain or shine.</p>
            </div>
        </div>
    </div>
</div>
@endsection
