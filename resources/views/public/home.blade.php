@extends('layouts.public')

@section('title', config('app.name').' — Home')

@section('content')
<section class="bg-brand-hero text-white hero-section">
    <div class="container py-4 position-relative">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-kicker reveal">Verified Matrimonial Bureau</span>
                <h1 class="hero-title display-3 fw-bold mt-3 mb-4 reveal reveal-delay-1">A meaningful match begins with trust.</h1>
                <p class="lead text-light opacity-75 mb-4 reveal reveal-delay-2">
                    Admin-verified profiles, strict CNIC screening, opposite-gender privacy boundaries, and consent-based WhatsApp contact access.
                </p>
                <div class="d-flex flex-wrap gap-3 reveal reveal-delay-3">
                    <a href="{{ route('register') }}" class="btn btn-brand-gold fw-bold px-4 py-3">Create Your Profile</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light px-4 py-3">Member Login</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-art reveal reveal-delay-2">
                    <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="hero-art-main" alt="Professional Rishta logo">
                    <div class="hero-art-badge">
                        <i class="bi bi-shield-check text-gold fs-3"></i>
                        <div class="fw-bold mt-2">Identity Verified</div>
                        <div class="small opacity-75">Privacy-first introductions</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container trust-strip">
    <div class="row g-3">
        <div class="col-md-4 reveal">
            <div class="trust-card p-4 d-flex gap-3 align-items-start">
                <span class="trust-icon"><i class="bi bi-person-check fs-4"></i></span>
                <div><h6 class="fw-bold mb-1">Admin-Verified</h6><p class="small text-muted mb-0">Manual review before account activation.</p></div>
            </div>
        </div>
        <div class="col-md-4 reveal reveal-delay-1">
            <div class="trust-card p-4 d-flex gap-3 align-items-start">
                <span class="trust-icon"><i class="bi bi-lock fs-4"></i></span>
                <div><h6 class="fw-bold mb-1">Protected Privacy</h6><p class="small text-muted mb-0">Contact details remain private until accepted.</p></div>
            </div>
        </div>
        <div class="col-md-4 reveal reveal-delay-2">
            <div class="trust-card p-4 d-flex gap-3 align-items-start">
                <span class="trust-icon"><i class="bi bi-chat-heart fs-4"></i></span>
                <div><h6 class="fw-bold mb-1">Respectful Matches</h6><p class="small text-muted mb-0">Consent-based introductions for serious families.</p></div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5 mt-4">
    <div class="row align-items-end mb-4 g-3">
        <div class="col-lg-7 reveal">
            <span class="section-kicker">Simple &amp; secure</span>
            <h2 class="section-title display-6 fw-bold mt-2 mb-0">Three steps to begin</h2>
        </div>
        <div class="col-lg-5 reveal reveal-delay-1">
            <p class="text-muted mb-0">Create a complete profile, complete verification, and connect only with compatible, approved members.</p>
        </div>
    </div>
    <div class="row g-4">
        @foreach ([['01','Create Profile','Submit your identity and family details.'],['02','Admin Verification','Your registration is reviewed and activated.'],['03','Find a Match','Search, shortlist, and send consent-based requests.']] as $index => $step)
            <div class="col-md-4 reveal reveal-delay-{{ $index }}">
                <article class="premium-card p-4 h-100">
                    <div class="text-gold fw-bold mb-3">{{ $step[0] }}</div>
                    <h3 class="h5 fw-bold">{{ $step[1] }}</h3>
                    <p class="text-muted small mb-0">{{ $step[2] }}</p>
                </article>
            </div>
        @endforeach
    </div>
</section>

<section class="py-5" style="background:linear-gradient(180deg,#fffaf5,#f7eee3)">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <span class="section-kicker">Membership options</span>
            <h2 class="section-title display-6 fw-bold mt-2 mb-2">Choose the right way to connect</h2>
            <p class="text-muted mb-0">Package activation and renewal are managed by Admin.</p>
        </div>
        <div class="row g-4">
        @foreach ($packages as $package)
            <div class="col-md-6 col-lg-3 reveal reveal-delay-{{ $loop->index % 4 }}">
                <div class="package-card h-100">
                    <div class="card-body d-flex flex-column justify-content-between p-4">
                        <div>
                            <h5 class="fw-bold text-brand">{{ $package->name }}</h5>
                            <p class="small text-muted">{{ $package->description }}</p>
                        </div>
                        @if (filled($adminWhatsapp))
                            @php
                                $waNumber = preg_replace('/\D+/', '', $adminWhatsapp);
                                $waMsg = urlencode("I am interested in the {$package->name} Package. Please share the registration details.");
                            @endphp
                            <a href="https://wa.me/{{ $waNumber }}?text={{ $waMsg }}" target="_blank" rel="noopener" class="btn btn-brand btn-sm mt-3">
                                <i class="bi bi-whatsapp me-1"></i> Enquire on WhatsApp
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
        </div>
        @if ($packages->isEmpty())
            <div class="alert alert-light border text-center mt-4">Membership packages will be available soon.</div>
        @endif
    </div>
</section>

<section class="container py-5">
    <div class="premium-card overflow-hidden reveal">
        <div class="row g-0 align-items-center">
            <div class="col-lg-7 p-4 p-lg-5">
                <span class="section-kicker">Start with confidence</span>
                <h2 class="section-title h1 fw-bold mt-2">Your introduction can begin today.</h2>
                <p class="text-muted mb-4">Register for a thoughtful, respectful and privacy-conscious matchmaking experience.</p>
                <a href="{{ route('register') }}" class="btn btn-brand px-4 py-3 fw-bold">Register Now</a>
            </div>
            <div class="col-lg-5 bg-brand-hero text-white p-4 p-lg-5">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-shield-lock-fill text-gold display-6"></i>
                    <div><div class="fw-bold">Secure by design</div><div class="small opacity-75">CNIC privacy · Consent-based contact · Admin review</div></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
