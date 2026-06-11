@extends('layouts.public')

@section('title', 'Privacy Policy - Courier')
@section('meta_description', 'Privacy Policy and data protection guidelines for Courier.')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h1 class="fw-bold mb-4">Privacy Policy</h1>
            <p class="text-muted mb-4">Last Updated: {{ date('F Y') }}</p>

            <div class="bg-white p-5 shadow-sm rounded border-0">
                <h4 class="fw-bold mt-4">1. Information We Collect</h4>
                <p class="text-muted">We collect personal information necessary to provide our logistics services, including your name, delivery address, phone number, and email. When interacting with our tracking services, IP addresses and basic browser metadata may be securely logged.</p>

                <h4 class="fw-bold mt-4">2. How We Use Your Information</h4>
                <p class="text-muted">Your data is strictly utilized for the execution of courier services, real-time shipment updates, billing, and necessary customer support operations. We do not sell your personal data to third parties.</p>

                <h4 class="fw-bold mt-4">3. Data Security</h4>
                <p class="text-muted">We employ enterprise-grade security architecture to safeguard your personal and shipment data from unauthorized access, alteration, or disclosure.</p>

                <h4 class="fw-bold mt-4">4. Contact Us</h4>
                <p class="text-muted">If you have any questions regarding this Privacy Policy, please contact our Data Protection Officer at privacy@courier.test.</p>
            </div>
        </div>
    </div>
</div>
@endsection
