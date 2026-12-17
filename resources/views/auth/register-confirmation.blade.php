@extends('layouts.auth')

@section('title', 'Registration Submitted — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4 text-center p-4 p-lg-5">
            <div class="mb-3">
                <i class="bi bi-check-circle-fill text-success display-4"></i>
            </div>
            <h2 class="fw-bold mb-2">Registration Submitted</h2>
            @if (filled($registrationNumber))
                <p class="lead mb-2">Your Registration Number: <span class="badge bg-dark fs-5">{{ $registrationNumber }}</span></p>
            @endif
            <p class="text-muted">
                Your registration is currently <strong>Pending Admin Approval</strong>. A confirmation email has been dispatched to your registered email address. You will be able to log in using your Registration Number and password once Admin approves your account and assigns a membership package.
            </p>
            <div class="mt-3">
                <a href="{{ route('home') }}" class="btn btn-brand">Return to Home</a>
            </div>
        </div>
    </div>
</div>
@endsection
