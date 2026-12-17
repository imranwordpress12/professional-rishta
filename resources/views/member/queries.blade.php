@extends('layouts.member')

@section('title', 'Contact Admin')

@section('content')
<h2 class="fw-bold mb-4">Contact Admin</h2>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body" style="max-height:520px;overflow-y:auto;">
        @forelse ($conversation->messages as $message)
            <div class="p-3 mb-2 rounded-3 {{ $message->is_admin ? 'bg-light border' : 'bg-brand-hero text-white ms-5' }}">
                <div class="small fw-bold">{{ $message->is_admin ? 'Admin' : 'You' }}</div>
                <div>{{ $message->body }}</div>
                <small class="{{ $message->is_admin ? 'text-muted' : 'text-white-50' }}">{{ $message->created_at->timezone('Asia/Karachi')->format('d M Y h:i A') }} PKT</small>
            </div>
        @empty
            <p class="text-muted mb-0">No messages in this conversation yet.</p>
        @endforelse
    </div>
</div>
<form method="POST" action="{{ route('member.queries.reply') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="query-body">Message</label>
        <textarea id="query-body" name="body" rows="4" class="form-control" required maxlength="5000">{{ old('body') }}</textarea>
    </div>
    <button type="submit" class="btn btn-brand">Send to Admin</button>
</form>
@endsection
