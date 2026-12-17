@extends('layouts.member')

@section('title', 'My Profile — '.config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-0">My Profile & Photo</h2>
        <p class="text-muted small mb-0">Changes save immediately. Email and CNIC changes require contacting Admin.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body text-center p-4">
                <img src="{{ route('member.profile.photo.show', $user) }}?v={{ $profile?->updated_at?->timestamp }}" alt="Profile Photo" class="profile-avatar-frame mb-3">
                <h6 class="fw-bold mb-1">{{ $user->name }}</h6>
                <p class="small text-muted mb-3">{{ $user->registration_number }} &bull; Age: {{ $profile?->age ?? 'N/A' }} yrs</p>

                <form action="{{ route('member.profile.photo.upload') }}" method="POST" enctype="multipart/form-data" class="mb-2">
                    @csrf
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control form-control-sm mb-2" required>
                    <button type="submit" class="btn btn-dark btn-sm w-100">Upload / Replace Photo</button>
                </form>

                @if (filled($profile?->photo_path))
                    <form action="{{ route('member.profile.photo.remove') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Remove Photo</button>
                    </form>
                @endif
                <div class="form-text mt-2">JPG, JPEG, or PNG only (max 2 MB).</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold">Account Details (Locked)</h6>
                <div class="small text-muted mb-2"><strong>Registration #:</strong> {{ $user->registration_number }}</div>
                <div class="small text-muted mb-2"><strong>Email:</strong> {{ $user->email }}</div>
                <div class="small text-muted mb-3"><strong>CNIC:</strong> {{ $user->maskedCnic() }}</div>
                <p class="small text-secondary mb-3">To update your email address, please contact Admin.</p>

                <hr>
                <h6 class="fw-bold text-danger">Request Account Deletion</h6>
                <p class="small text-muted">Submitting a deletion request hides your profile and locks login pending Admin review.</p>
                <form action="{{ route('member.account.deletion') }}" method="POST" onsubmit="return confirm('Submit account deletion request? You will be logged out while Admin reviews your request.');">
                    @csrf
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="confirm_deletion" value="1" id="confirmDeletionCheck" required>
                        <label class="form-check-label small" for="confirmDeletionCheck">I confirm I want to request account deletion.</label>
                    </div>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">Submit Deletion Request</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <form action="{{ route('member.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('partials.profile-form-fields', ['mode' => 'edit', 'user' => $user, 'profile' => $profile])

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-dark px-4 fw-semibold">Save Profile Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
