<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
    @php
        $contactWhatsapp = \App\Models\SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number'));
        $contactEmail = \App\Models\SiteSetting::getValue('admin_contact_email', config('matrimonial.contact.email'));
    @endphp

    @if (filled($contactWhatsapp) || filled($contactEmail))
        <div class="public-topbar text-light py-2 small">
            <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-3">
                    @if (filled($contactWhatsapp))
                        <span><i class="bi bi-whatsapp text-gold me-1"></i> {{ $contactWhatsapp }}</span>
                    @endif
                    @if (filled($contactEmail))
                        <span><i class="bi bi-envelope text-gold me-1"></i> {{ $contactEmail }}</span>
                    @endif
                </div>
                <span class="text-secondary">Verified Matrimonial Portal</span>
            </div>
        </div>
    @endif

    <nav class="navbar navbar-expand-lg bg-white public-navbar border-bottom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="public-brand-logo" alt="{{ config('app.name') }} logo">
                <span class="text-brand">{{ config('app.name') }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('packages.*') ? 'active' : '' }}" href="{{ route('packages.index') }}">Packages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('success-stories.*') ? 'active' : '' }}" href="{{ route('success-stories.index') }}">Success Stories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link public-nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact Us</a>
                    </li>
                </ul>

                <div class="d-flex gap-2 align-items-center">
                    @auth
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-brand btn-sm">Admin Panel</a>
                        @else
                            <a href="{{ route('member.dashboard') }}" class="btn btn-brand btn-sm">My Dashboard</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm px-3">Member Login</a>
                        <a href="{{ route('register') }}" class="btn btn-brand btn-sm px-3">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="footer-premium text-light pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4 pb-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="public-brand-logo" alt="">
                        <span class="fw-bold">{{ config('app.name') }}</span>
                    </div>
                    <p class="small text-light opacity-75 mb-0">Respectful, privacy-focused matchmaking for serious families seeking a dignified relationship.</p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="text-gold mb-3">Explore</h6>
                    <div class="d-flex flex-column gap-2 small">
                        <a href="{{ route('about') }}" class="text-light text-decoration-none opacity-75">About Us</a>
                        <a href="{{ route('packages.index') }}" class="text-light text-decoration-none opacity-75">Packages</a>
                        <a href="{{ route('success-stories.index') }}" class="text-light text-decoration-none opacity-75">Success Stories</a>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <h6 class="text-gold mb-3">Member Area</h6>
                    <div class="d-flex flex-column gap-2 small">
                        <a href="{{ route('login') }}" class="text-light text-decoration-none opacity-75">Member Login</a>
                        <a href="{{ route('register') }}" class="text-light text-decoration-none opacity-75">Create Registration</a>
                        <a href="{{ route('admin.login') }}" class="text-light text-decoration-none opacity-75">Admin Login</a>
                    </div>
                </div>
            </div>
            <div class="border-top border-secondary pt-3 d-flex flex-wrap justify-content-between gap-2 small text-light opacity-75">
                <span>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</span>
                <span>Verified &amp; privacy-focused matchmaking</span>
            </div>
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
