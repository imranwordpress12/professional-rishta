@extends('layouts.member')

@section('title', 'Daily Profile View Limit')

@section('content')
<div class="alert alert-warning">
    <h4 class="alert-heading">Daily profile view limit reached</h4>
    <p>Your daily profile view limit has been reached. Your limit will reset at 12:00 AM PKT.</p>
    @if (filled($adminWhatsapp))
        <p class="mb-0">Contact Admin on WhatsApp: <strong>{{ $adminWhatsapp }}</strong></p>
    @endif
</div>
<a href="{{ route('member.search') }}" class="btn btn-brand">Back to Search</a>
@endsection
