@extends('layouts.auth')

@section('title', 'Member Login — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card auth-card border-0">
            <div class="card-body p-4 p-lg-5">
                <h3 class="fw-bold mb-1">Member Login</h3>
                <p class="text-muted small mb-4">Log in using your Registration Number (e.g., PR1) and password.</p>

                <form action="{{ route('login.authenticate') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Registration Number</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number') }}" placeholder="PR1" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                        <a href="{{ route('register') }}" class="small text-decoration-none">New Registration</a>
                    </div>
                    <button type="submit" class="btn btn-brand w-100 fw-semibold">Sign In</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
