@extends('layouts.auth')

@section('title', 'Member Registration — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card auth-card border-0">
            <div class="card-body p-4 p-lg-5">
                <h2 class="fw-bold mb-1">Member Registration</h2>
                <p class="text-muted small mb-4">Complete all required fields below. Your registration will be reviewed by Admin before dashboard access is enabled.</p>

                <form action="{{ route('register.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <h5 class="fw-bold border-bottom pb-2 mb-3">Account & Identity Information</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">CNIC (13 Digits) <span class="text-danger">*</span></label>
                            <input type="text" name="cnic" value="{{ old('cnic') }}" placeholder="35202-1234567-1" class="form-control" required>
                            <div class="form-text">Identity verification only. Never used as your password and never shown publicly.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Create Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                            <div class="form-text">Minimum 8 characters with letters and numbers.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Profile Picture (Optional)</label>
                            <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control">
                            <div class="form-text">JPG, JPEG, or PNG only. Maximum size 2 MB.</div>
                        </div>
                    </div>

                    @include('partials.profile-form-fields', ['mode' => 'create', 'user' => null, 'profile' => null])

                    <div class="mt-4 d-flex justify-content-between align-items-center">
                        <a href="{{ route('login') }}" class="small text-decoration-none">Already approved? Log in here</a>
                        <button type="submit" class="btn btn-brand px-4 py-2 fw-semibold">Submit Registration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
