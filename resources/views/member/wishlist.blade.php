@extends('layouts.member')

@section('title', 'My Wishlist')

@section('content')
<h2 class="fw-bold mb-4">My Wishlist</h2>
<div class="row g-3">
    @forelse ($wishlistItems as $item)
        @php($member = $item->targetUser)
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h5 class="fw-bold">{{ $member->name }}</h5>
                    <p class="text-muted small">{{ $member->profile?->age }} yrs &bull; {{ $member->profile?->city?->name }}</p>
                    <a href="{{ route('member.profiles.show', $member) }}" class="btn btn-brand btn-sm">View Profile</a>
                    <form method="POST" action="{{ route('member.wishlist.destroy', $member) }}" class="d-inline">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">Remove</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-light border">Your Wishlist is empty.</div></div>
    @endforelse
</div>
@endsection
