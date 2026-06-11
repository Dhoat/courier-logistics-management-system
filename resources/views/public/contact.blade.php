@extends('layouts.public')

@section('title', 'Contact Us - Courier')
@section('meta_description', 'Get in touch with our support and sales teams for any logistics inquiries.')

@section('content')
<div class="bg-primary text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold">Contact Us</h1>
        <p class="lead">We're here to help with all your logistics needs.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row">
        <!-- Contact Info -->
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-4">Get in Touch</h4>
                    <div class="d-flex mb-3">
                        <i class="bi bi-geo-alt fs-3 text-primary me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Head Office</h6>
                            <p class="text-muted mb-0">123 Logistics Park, Mumbai, India</p>
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <i class="bi bi-envelope fs-3 text-primary me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Email Support</h6>
                            <p class="text-muted mb-0">support@courier.test</p>
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <i class="bi bi-telephone fs-3 text-primary me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Toll-Free Support</h6>
                            <p class="text-muted mb-0">+91 1800 123 4567</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5">
                    <h4 class="fw-bold mb-4">Send us a Message</h4>
                    <form action="{{ route('contact.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subject <span class="text-danger">*</span></label>
                                <select name="subject" class="form-select" required>
                                    <option value="" disabled selected>Select an option</option>
                                    <option value="General Inquiry">General Inquiry</option>
                                    <option value="Corporate Sales">Corporate Sales</option>
                                    <option value="Support">Customer Support</option>
                                    <option value="Feedback">Feedback / Complaints</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Your Message <span class="text-danger">*</span></label>
                                <textarea name="message" class="form-control" rows="5" required></textarea>
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary px-5">Send Message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
