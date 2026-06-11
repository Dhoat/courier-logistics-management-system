@extends('layouts.public')

@section('title', 'Careers - Courier')
@section('meta_description', 'Explore career opportunities at Courier and join a team dedicated to logistics excellence.')

@section('content')
<div class="bg-primary text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold">Join Our Team</h1>
        <p class="lead">Build a rewarding career in the fast-paced logistics industry.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5">
                    <form action="{{ route('careers.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <h4 class="mb-4 fw-bold">Personal Information</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" class="form-control" required>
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

                        <h4 class="mb-4 fw-bold">Application Details</h4>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Position Applied For <span class="text-danger">*</span></label>
                                <select name="position_applied" class="form-select" required>
                                    <option value="" disabled selected>Select a position</option>
                                    <option value="Delivery Executive">Delivery Executive</option>
                                    <option value="Hub Operations Manager">Hub Operations Manager</option>
                                    <option value="Customer Support Executive">Customer Support Executive</option>
                                    <option value="Logistics Coordinator">Logistics Coordinator</option>
                                    <option value="IT Support">IT Support Specialist</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Upload Resume (PDF/DOC, Max 5MB) <span class="text-danger">*</span></label>
                                <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Cover Letter / Message</label>
                                <textarea name="cover_letter" class="form-control" rows="4"></textarea>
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
