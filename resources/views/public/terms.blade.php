@extends('layouts.public')

@section('title', 'Terms & Conditions - Courier')
@section('meta_description', 'Terms and Conditions governing the use of Courier logistics services.')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h1 class="fw-bold mb-4">Terms & Conditions</h1>
            <p class="text-muted mb-4">Last Updated: {{ date('F Y') }}</p>

            <div class="bg-white p-5 shadow-sm rounded border-0">
                <h4 class="fw-bold mt-4">1. Service Agreements</h4>
                <p class="text-muted">By booking a shipment with Courier, you agree to these Terms & Conditions. The company reserves the right to refuse service for hazardous, illegal, or improperly packaged goods.</p>

                <h4 class="fw-bold mt-4">2. Liability Limits</h4>
                <p class="text-muted">Our liability for lost or damaged goods is strictly limited to the declared value at the time of booking, subject to our standard transit insurance clauses. Exclusions apply for acts of God (Force Majeure).</p>

                <h4 class="fw-bold mt-4">3. Delivery Timelines</h4>
                <p class="text-muted">Estimated delivery dates are provided as guidelines and are not legally binding guarantees unless explicitly booked under a strictly guaranteed Premium Service tier.</p>

                <h4 class="fw-bold mt-4">4. Governing Law</h4>
                <p class="text-muted">These terms are governed by the laws of India. Any disputes shall be subject to the exclusive jurisdiction of the courts located in Mumbai.</p>
            </div>
        </div>
    </div>
</div>
@endsection
