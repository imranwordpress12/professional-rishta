@extends('layouts.admin')

@section('title', 'Reviews')

@section('content')
<h2 class="fw-bold mb-4">Reviews</h2>
<form method="GET" class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body d-flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search reviewer or profile owner">
        <select name="status" class="form-select" style="max-width:180px">
            <option value="">Any Status</option>
            @foreach (['active', 'deleted', 'removed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-brand">Search</button>
    </div>
</form>

@foreach ($reviews as $review)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <strong>{{ $review->rating ? $review->rating.' / 5' : 'Removed/Deleted' }}</strong>
                    <span class="text-muted small">Reviewer: {{ $review->reviewer->name }}; Profile: {{ $review->profileOwner->name }}</span>
                </div>
                <span class="badge {{ $review->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($review->status) }}</span>
            </div>
            @if (filled($review->comment))<p class="mt-2 mb-2">{{ $review->comment }}</p>@endif
            @if ($review->status === 'active')
                <form method="POST" action="{{ route('admin.reviews.remove', $review) }}" onsubmit="return confirm('Remove this review permanently?');">
                    @csrf
                    <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Optional removal reason">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Remove Review</button>
                </form>
            @endif
        </div>
    </div>
@endforeach
<div>{{ $reviews->links() }}</div>
@endsection
