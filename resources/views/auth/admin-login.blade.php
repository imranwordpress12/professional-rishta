@extends('layouts.auth')

@section('title', 'Admin Login — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-lg-5">
                <h3 class="fw-bold mb-1">Admin Sign In</h3>
                <p class="text-muted small mb-4">Authorized Administrator access only.</p>

                <form action="{{ route('admin.login.authenticate') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Admin Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 fw-semibold">Sign In to Admin Panel</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
