@extends('layouts.public')

@section('title', 'About Us — '.config('app.name'))

@section('content')
<section class="bg-brand-hero text-white py-5">
    <div class="container py-4 reveal">
        <span class="hero-kicker">About us</span>
        <h1 class="section-title text-white display-5 fw-bold mt-2 mb-0">About {{ config('app.name') }}</h1>
    </div>
</section>
<div class="container py-5">
    <div class="premium-card p-4 p-lg-5 reveal">
        <p class="text-secondary mb-4">
            {{ config('app.name') }} is a privacy-focused matrimonial platform designed for respectful families. Every registration is reviewed by Admin prior to activation, CNIC and residential addresses are strictly protected, and WhatsApp numbers are disclosed only upon mutual connection acceptance.
        </p>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="premium-card p-4 h-100 reveal reveal-delay-1">
                    <i class="bi bi-person-check text-brand fs-3"></i>
                    <h6 class="fw-bold">Verified Registrations</h6>
                    <p class="small text-muted mb-0">Unique CNIC screening and manual Admin approval prevent duplicate or unauthorized accounts.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="premium-card p-4 h-100 reveal reveal-delay-2">
                    <i class="bi bi-gender-ambiguous text-brand fs-3"></i>
                    <h6 class="fw-bold">Opposite-Gender Privacy</h6>
                    <p class="small text-muted mb-0">Search and profile access are strictly scoped to eligible opposite-gender members.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="premium-card p-4 h-100 reveal reveal-delay-3">
                    <i class="bi bi-chat-heart text-brand fs-3"></i>
                    <h6 class="fw-bold">Consent-First Contact</h6>
                    <p class="small text-muted mb-0">WhatsApp access unlocks only when a connection request is accepted and both accounts remain active.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
