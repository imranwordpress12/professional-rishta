@extends('layouts.public')

@section('title', 'Contact Us — '.config('app.name'))

@section('content')
<section class="bg-brand-hero text-white py-5">
    <div class="container py-4 reveal">
        <span class="hero-kicker">Get in touch</span>
        <h1 class="section-title text-white display-5 fw-bold mt-2 mb-0">Contact Us</h1>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="premium-card reveal">
                    <div class="card-body p-4 p-lg-5">
                        @if (filled($adminWhatsapp))
                            <p><i class="bi bi-whatsapp text-success me-2"></i><strong>WhatsApp:</strong> {{ $adminWhatsapp }}</p>
                        @endif
                        @if (filled($adminEmail))
                            <p><i class="bi bi-envelope text-brand me-2"></i><strong>Email:</strong> {{ $adminEmail }}</p>
                        @endif
                        <p class="text-muted small mb-0">Public website enquiries are submitted through the logged-in conversation area.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="premium-card p-4 p-lg-5 h-100 reveal reveal-delay-1">
                    <i class="bi bi-chat-square-heart text-brand display-5"></i>
                    <h2 class="h4 fw-bold mt-3">Private support conversation</h2>
                    <p class="text-muted">Verified members can send a message securely to the Admin team.</p>
                    @auth
                        <a href="{{ route('member.queries.show') }}" class="btn btn-brand px-4">Open Contact Conversation</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-brand px-4">Login to Submit a Query</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
