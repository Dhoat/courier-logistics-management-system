<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>@yield('title', 'Courier Operations Portal')</title>
    <meta name="description" content="Courier Management Software Operations Portal and Tracking.">
    
    <!-- Bootstrap 5 & Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Premium Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-color: #0b0f19;
            --card-bg: rgba(255, 255, 255, 0.03);
            --border-color: rgba(255, 255, 255, 0.08);
            --accent-glow: rgba(13, 110, 253, 0.3);
            --text-muted: #8b949e;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at 50% 50%, #161e31 0%, var(--bg-color) 80%);
            color: #f0f6fc;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }

        /* Standalone Navbar Style */
        .portal-nav {
            background: rgba(11, 15, 25, 0.7);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
        }

        .portal-brand {
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #ffffff !important;
        }

        .portal-brand i {
            color: #0d6efd;
            filter: drop-shadow(0 0 8px var(--accent-glow));
        }

        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Glassmorphism Card Style */
        .glass-card {
            background: var(--card-bg);
            backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }

        /* Glowing Action Buttons */
        .btn-glow-primary {
            background: linear-gradient(135deg, #0d6efd, #0b58ca);
            border: none;
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 4px 15px var(--accent-glow);
            transition: all 0.3s ease;
        }

        .btn-glow-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.5);
            color: white;
        }

        .btn-glow-outline {
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: transparent;
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-glow-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: white;
            transform: translateY(-2px);
            color: white;
        }

        .portal-footer {
            border-top: 1px solid var(--border-color);
            background: rgba(11, 15, 25, 0.5);
            padding: 20px 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <!-- Standalone Header -->
    <nav class="navbar navbar-expand-lg portal-nav py-3">
        <div class="container">
            <a class="navbar-brand portal-brand" href="{{ url('/tracking') }}">
                <i class="bi bi-box-seam me-2"></i>COURIER SOFTWARE
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="{{ url('/tracking') }}" class="btn btn-sm btn-outline-light px-3">
                    <i class="bi bi-geo-alt me-1"></i>Track
                </a>
                <a href="{{ url('/admin') }}" class="btn btn-sm btn-primary px-3">
                    <i class="bi bi-shield-lock me-1"></i>Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="py-5">
        @yield('content')
    </main>

    <!-- Standalone Footer -->
    <footer class="portal-footer text-center">
        <div class="container">
            <p class="mb-0">© 2026 Courier Management Platform. All rights reserved.</p>
            <p class="mb-0 text-muted" style="font-size: 0.8rem;">Authorized Personnel Access Only • System Version 1.2.0</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmxc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
