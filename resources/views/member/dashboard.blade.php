@extends('layouts.member')

@section('title', 'Member Dashboard — '.config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-0">Welcome, {{ $user->name }}</h2>
        <p class="text-muted small mb-0">Registration Number: <strong>{{ $user->registration_number }}</strong></p>
    </div>
    <a href="{{ route('member.profile.edit') }}" class="btn btn-dark btn-sm">Edit Profile & Photo</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Current Package</div>
                <div class="fs-4 fw-bold mt-1">{{ $user->currentPackage?->name ?? 'None' }}</div>
                <div class="small text-muted mt-1">
                    @if ($user->subscription_expires_on)
                        Expires: <strong>{{ $user->subscription_expires_on->format('d M Y') }}</strong>
                        ({{ $remainingDays }} {{ \Illuminate\Support\Str::plural('day', $remainingDays) }} remaining — access ends at 12:00 AM PKT on this date)
                    @endif
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="fw-bold mb-0">Daily Usage</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="small text-muted">Profile Views</div>
                                <div class="fw-bold">{{ $usage['views_used'] }} / {{ $usage['views_limit'] }} used ({{ $usage['views_remaining'] }} remaining)</div>
                                @if ($usage['views_exhausted'])
                                    <small class="text-danger">Limit reached. Resets at 12:00 AM PKT.</small>
                                @elseif ($usage['views_warning'])
                                    <small class="text-warning">Usage warning threshold reached.</small>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted">Connection Requests</div>
                                <div class="fw-bold">{{ $usage['requests_used'] }} / {{ $usage['requests_limit'] }} used ({{ $usage['requests_remaining'] }} remaining)</div>
                                @if ($usage['requests_exhausted'])
                                    <small class="text-danger">Limit reached. Resets at 12:00 AM PKT.</small>
                                @elseif ($usage['requests_warning'])
                                    <small class="text-warning">Usage warning threshold reached.</small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Wishlist</h5>
                        <a href="{{ route('member.wishlist.index') }}" class="btn btn-outline-secondary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        @forelse ($wishlistItems as $item)
                            @php($wishlistUser = $item->targetUser)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <div class="fw-bold">{{ $wishlistUser->name }}</div>
                                    <small class="text-muted">{{ $wishlistUser->profile?->city?->name }} &bull; {{ $wishlistUser->profile?->education }}</small>
                                </div>
                                <a href="{{ route('member.profiles.show', $wishlistUser) }}" class="btn btn-outline-primary btn-sm">View</a>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Your Wishlist is empty.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Profile Summary</div>
                <div class="fw-bold mt-1">{{ $user->profile?->age }} yrs &bull; {{ $user->profile?->city?->name }}</div>
                <div class="small text-muted mt-1">{{ $user->profile?->education }} &bull; {{ $user->profile?->caste?->name }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Unread Notifications</div>
                <div class="fs-4 fw-bold mt-1">{{ $unreadCount }}</div>
                <div class="small text-muted mt-1">Account & profile alerts</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Dashboard Notifications</h5>
        <span class="badge bg-secondary">{{ $notifications->count() }}</span>
    </div>
    <div class="card-body">
        @forelse ($notifications as $notification)
            <div class="p-3 rounded-3 border mb-2 {{ $notification->isRead() ? 'bg-white' : 'bg-light border-primary-subtle' }}">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <div class="fw-bold small">
                            {{ $notification->title }}
                            @if (! $notification->isRead())
                                <span class="badge bg-primary ms-1">Unread</span>
                            @endif
                        </div>
                        <p class="small text-muted mb-1">{{ $notification->body }}</p>
                        <small class="text-secondary">{{ $notification->created_at->timezone('Asia/Karachi')->format('d M Y h:i A') }} PKT</small>
                    </div>
                    @if (! $notification->isRead())
                        <form action="{{ route('member.notifications.read', $notification) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary btn-sm">Mark Read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-muted small mb-0">No notifications yet.</p>
        @endforelse
    </div>
</div>
@endsection
