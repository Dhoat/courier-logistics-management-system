<footer class="bg-dark text-light pt-5 pb-3 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-box-seam me-2"></i>COURIER</h5>
                <p class="text-muted">Enterprise-grade courier and logistics solutions delivering trust, speed, and reliability across the nation.</p>
            </div>
            <div class="col-md-2 mb-4">
                <h5 class="mb-3">Quick Links</h5>
                <ul class="list-unstyled text-muted">
                    <li><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                    <li><a href="{{ route('tracking') }}" class="text-decoration-none text-muted">Track Shipment</a></li>
                    <li><a href="{{ route('services') }}" class="text-decoration-none text-muted">Services</a></li>
                    <li><a href="{{ route('network') }}" class="text-decoration-none text-muted">Our Network</a></li>
                </ul>
            </div>
            <div class="col-md-2 mb-4">
                <h5 class="mb-3">Company</h5>
                <ul class="list-unstyled text-muted">
                    <li><a href="{{ route('about') }}" class="text-decoration-none text-muted">About Us</a></li>
                    <li><a href="{{ route('careers') }}" class="text-decoration-none text-muted">Careers</a></li>
                    <li><a href="{{ route('franchise') }}" class="text-decoration-none text-muted">Franchise</a></li>
                    <li><a href="{{ route('contact') }}" class="text-decoration-none text-muted">Contact Us</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5 class="mb-3">Contact Info</h5>
                <ul class="list-unstyled text-muted">
                    <li><i class="bi bi-geo-alt me-2"></i> 123 Logistics Park, Mumbai, India</li>
                    <li><i class="bi bi-envelope me-2"></i> support@courier.test</li>
                    <li><i class="bi bi-telephone me-2"></i> +91 1800 123 4567</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary">
        <div class="row align-items-center">
            <div class="col-md-6 text-muted small">
                &copy; {{ date('Y') }} Courier Logistics. All rights reserved.
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="{{ route('privacy') }}" class="text-decoration-none text-muted me-3">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="text-decoration-none text-muted">Terms & Conditions</a>
            </div>
        </div>
    </div>
</footer>
