@extends('layouts.public')

@section('title', 'Packages — '.config('app.name'))

@section('content')
<section class="bg-brand-hero text-white py-5">
    <div class="container py-4 text-center reveal">
        <span class="hero-kicker">Membership plans</span>
        <h1 class="section-title text-white display-5 fw-bold mt-2 mb-2">Membership Packages</h1>
        <p class="text-light opacity-75 mb-0">All prices are in PKR. Package activation and renewal are handled by Admin.</p>
    </div>
</section>
<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-4">
            @foreach ($packages as $package)
                <div class="col-md-6 col-xl-3">
                    <div class="package-card h-100 overflow-hidden reveal">
                        <img src="{{ route('packages.image', $package) }}" class="card-img-top" alt="{{ $package->name }}" style="height:180px;object-fit:cover;">
                        <div class="card-body d-flex flex-column">
                            <h3 class="h4 fw-bold">{{ $package->name }}</h3>
                            <div class="fs-3 fw-bold text-brand mb-2">Rs. {{ number_format((float) $package->price_pkr) }} / month</div>
                            <p class="text-muted small">{{ $package->description }}</p>
                            <ul class="small ps-3 mb-3">
                                @foreach ($package->features ?? [] as $feature)
                                    <li>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <div class="small mb-3">
                                <div><strong>{{ $package->daily_profile_view_limit }}</strong> profile views / day</div>
                                <div><strong>{{ $package->daily_request_limit }}</strong> requests / day</div>
                            </div>
                            @if (filled($adminWhatsapp))
                                @php
                                    $message = urlencode("I am interested in the {$package->name} Package. Please share the registration details.");
                                @endphp
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $adminWhatsapp) }}?text={{ $message }}" target="_blank" rel="noopener" class="btn btn-success mt-auto">
                                    <i class="bi bi-whatsapp me-1"></i> Enquire on WhatsApp
                                </a>
                            @else
                                <button type="button" class="btn btn-secondary mt-auto" disabled>WhatsApp contact not configured</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
