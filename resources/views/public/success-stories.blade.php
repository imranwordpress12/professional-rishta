@extends('layouts.public')

@section('title', 'Success Stories — '.config('app.name'))

@section('content')
<section class="bg-brand-hero text-white py-5">
    <div class="container py-4 reveal">
        <span class="hero-kicker">Happy beginnings</span>
        <h1 class="section-title text-white display-5 fw-bold mt-2 mb-0">Success Stories</h1>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            @forelse ($stories as $story)
                <div class="col-md-6">
                    <article class="story-card h-100 overflow-hidden reveal">
                        @if ($story->photo_path)
                            <img src="{{ route('success-stories.photo', $story) }}" class="card-img-top" alt="{{ $story->couple_names }}" style="height:260px;object-fit:cover;">
                        @endif
                        <div class="card-body">
                            <h2 class="h4 fw-bold">{{ $story->title }}</h2>
                            <p class="text-brand fw-semibold">{{ $story->couple_names }}</p>
                            <p>{{ $story->description }}</p>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12"><div class="alert alert-light border">No published Success Stories yet.</div></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
