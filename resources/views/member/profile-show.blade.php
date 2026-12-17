@extends('layouts.member')

@section('title', 'Member Profile')

@section('content')
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h2 class="fw-bold">{{ $member->name }}</h2>
                <p class="text-muted">{{ $profile?->age }} yrs &bull; {{ $profile?->city?->name }}</p>
            </div>
            @if ($isWishlisted)
                <form method="POST" action="{{ route('member.wishlist.destroy', $member) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger"><i class="bi bi-heart-fill"></i> Remove Wishlist</button>
                </form>
            @else
                <form method="POST" action="{{ route('member.wishlist.store', $member) }}">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="bi bi-heart"></i> Add to Wishlist</button>
                </form>
            @endif
        </div>

        <div class="row g-3 mt-2">
            <div class="col-md-6"><strong>Education:</strong> {{ $profile?->education }}</div>
            <div class="col-md-6"><strong>Job / Business:</strong> {{ $profile?->job_business }}</div>
            <div class="col-md-6"><strong>Caste / Community:</strong> {{ $profile?->caste?->name }}</div>
            <div class="col-md-6"><strong>Marital Status:</strong> {{ $profile?->marital_status?->label() }}</div>
            <div class="col-md-6"><strong>Height:</strong> {{ $profile?->height }}</div>
            <div class="col-md-6"><strong>Complexion:</strong> {{ $profile?->complexion }}</div>
        </div>

        @if ($canViewWhatsApp)
            <div class="alert alert-success mt-4">
                <strong>Accepted connection WhatsApp:</strong>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $member->whatsapp_number) }}" target="_blank" rel="noopener">{{ $member->whatsapp_number }}</a>
            </div>
        @else
            <div class="alert alert-light border mt-4">WhatsApp is visible only after a valid accepted connection.</div>
        @endif

        @if (! $connection || $connection->status->value === 'rejected' || $connection->status->value === 'cancelled')
            @if (! $usage['requests_exhausted'])
                <form method="POST" action="{{ route('member.requests.store', $member) }}">
                    @csrf
                    <button type="submit" class="btn btn-brand">Send Connection Request</button>
                </form>
            @else
                <div class="alert alert-warning">Your daily request limit has been reached. Your limit will reset at 12:00 AM PKT.</div>
            @endif
        @elseif ($connection->status->value === 'pending')
            <button type="button" class="btn btn-secondary" disabled>Request Pending</button>
        @elseif ($connection->status->value === 'admin_removed')
            <button type="button" class="btn btn-dark" disabled>Connection Removed by Admin</button>
        @endif

        <div class="mt-4">
            <h3 class="h5 fw-bold">Reviews</h3>
            @forelse ($activeReviews as $review)
                <div class="border rounded-3 p-3 mb-2">
                    <div class="fw-bold">{{ $review->rating }} / 5 <span class="text-muted small">by {{ $review->reviewer->name }}</span></div>
                    @if (filled($review->comment))<p class="mb-0">{{ $review->comment }}</p>@endif
                </div>
            @empty
                <p class="text-muted small">No published reviews yet.</p>
            @endforelse

            @if ($ownReview)
                @if ($ownReview->status === 'active')
                    <form method="POST" action="{{ route('member.reviews.update', $ownReview) }}" class="mt-3">
                        @csrf @method('PUT')
                        <label class="form-label">Edit Your Review</label>
                        <select name="rating" class="form-select mb-2" required>
                            @for ($rating = 1; $rating <= 5; $rating++)
                                <option value="{{ $rating }}" @selected($ownReview->rating === $rating)>{{ $rating }} Star{{ $rating > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                        <textarea name="comment" class="form-control mb-2" maxlength="3000">{{ $ownReview->comment }}</textarea>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Update Review</button>
                    </form>
                    <form method="POST" action="{{ route('member.reviews.destroy', $ownReview) }}" class="mt-2" onsubmit="return confirm('Delete this review? It cannot be submitted again.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete Review</button>
                    </form>
                @elseif ($ownReview->status === 'deleted')
                    <p class="text-muted small mt-3">Your deleted review is permanently recorded and cannot be submitted again.</p>
                @elseif ($ownReview->status === 'removed')
                    <p class="text-muted small mt-3">Your review was removed by Admin and cannot be resubmitted.</p>
                @endif
            @elseif ($reviewEligible)
                <form method="POST" action="{{ route('member.reviews.store', $member) }}" class="mt-3">
                    @csrf
                    <label class="form-label">Submit Your Review</label>
                    <select name="rating" class="form-select mb-2" required>
                        <option value="">Select Rating</option>
                        @for ($rating = 1; $rating <= 5; $rating++)
                            <option value="{{ $rating }}">{{ $rating }} Star{{ $rating > 1 ? 's' : '' }}</option>
                        @endfor
                    </select>
                    <textarea name="comment" class="form-control mb-2" maxlength="3000" placeholder="Optional comment"></textarea>
                    <button type="submit" class="btn btn-brand btn-sm">Publish Review</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
