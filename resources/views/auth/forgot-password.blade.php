@extends('layouts.auth')

@section('title', 'Forgot Password — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-lg-5">
                <h3 class="fw-bold mb-1">Forgot Password</h3>
                <p class="text-muted small mb-4">Enter your registered email address to receive a single-use password reset link.</p>

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-brand w-100 fw-semibold">Send Reset Link</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
