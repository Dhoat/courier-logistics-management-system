@extends('layouts.public')

@section('title', 'Franchise Partner - Courier')
@section('meta_description', 'Become a franchise partner with Courier and grow your logistics business with a trusted national brand.')

@section('content')
<div class="bg-light py-5">
    <div class="container text-center">
        <h1 class="fw-bold">Become a Franchise Partner</h1>
        <p class="lead text-muted">Join a rapidly growing logistics network and build a profitable business.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5">
                    <form action="{{ route('franchise.store') }}" method="POST">
                        @csrf
                        <h4 class="mb-4 fw-bold">Applicant Details</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label class="form-label">Full Name / Company Name <span class="text-danger">*</span></label>
                                <input type="text" name="applicant_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>
                        </div>

                        <h4 class="mb-4 fw-bold">Proposed Location</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">State <span class="text-danger">*</span></label>
                                <input type="text" name="state" class="form-control" required>
                            </div>
                        </div>

                        <h4 class="mb-4 fw-bold">Business Details</h4>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Available Investment Budget (INR)</label>
                                <select name="investment_budget" class="form-select">
                                    <option value="" selected>Select budget range</option>
                                    <option value="500000">Below 5 Lakhs</option>
                                    <option value="1000000">5 - 10 Lakhs</option>
                                    <option value="2000000">10 - 20 Lakhs</option>
                                    <option value="5000000">Above 20 Lakhs</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Additional Information / Prior Experience</label>
                                <textarea name="additional_info" class="form-control" rows="4"></textarea>
                            </div>
                            <div class="col-12 mt-4 text-end">
                                <button type="submit" class="btn btn-primary btn-lg px-5">Submit Application</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
