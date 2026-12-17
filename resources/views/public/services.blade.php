@extends('layouts.public')

@section('title', 'Services — '.config('app.name'))

@section('content')
<section class="bg-brand-hero text-white py-5">
    <div class="container py-4 reveal">
        <span class="hero-kicker">Matrimonial services</span>
        <h1 class="section-title text-white display-5 fw-bold mt-2 mb-0">Our Services</h1>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            @foreach ($services as $service)
                <div class="col-md-6 col-lg-4">
                    <article class="premium-card h-100 overflow-hidden reveal">
                        @if ($service->image_path)
                            <img src="{{ route('services.image', $service) }}" class="card-img-top" alt="{{ $service->name }}" style="height:180px;object-fit:cover;">
                        @endif
                        <div class="card-body">
                            <h2 class="h4 fw-bold">{{ $service->name }}</h2>
                            <p class="text-muted">{{ $service->short_description }}</p>
                            <p class="small">{{ $service->detailed_description }}</p>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        @if ($services->isEmpty())
            <div class="alert alert-light border">No services are currently listed.</div>
        @endif
    </div>
</section>
@endsection
