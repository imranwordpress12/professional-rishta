@extends('layouts.auth')

@section('title', 'Account Suspended — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-lg-5 text-center">
            <h2 class="fw-bold text-danger mb-2">Account Suspended</h2>
            <p class="text-muted mb-3">
                Your account (<strong>{{ $user->registration_number }}</strong>) is currently suspended. Your profile is hidden from search, full profile access is disabled, and WhatsApp visibility for accepted connections is temporarily hidden.
            </p>
            @if (filled($user->suspension_reason))
                <p class="small bg-light border rounded-3 p-3"><strong>Reason:</strong> {{ $user->suspension_reason }}</p>
            @endif
            <p class="small text-muted">Please contact Admin for assistance.</p>
            <form action="{{ route('logout') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-dark">Logout</button>
            </form>
        </div>
    </div>
</div>
@endsection
