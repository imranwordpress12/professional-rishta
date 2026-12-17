@extends('layouts.admin')

@section('title', 'Query Thread')

@section('content')
<h2 class="fw-bold mb-3">{{ $conversation->user->name }} <span class="small text-muted">{{ $conversation->user->registration_number }}</span></h2>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        @foreach ($conversation->messages as $message)
            <div class="p-3 mb-2 rounded-3 {{ $message->is_admin ? 'bg-light border ms-5' : 'bg-brand-hero text-white me-5' }}">
                <div class="small fw-bold">{{ $message->is_admin ? 'Admin' : $conversation->user->name }}</div>
                <div>{{ $message->body }}</div>
                <small class="text-secondary">{{ $message->created_at->timezone('Asia/Karachi')->format('d M Y h:i A') }} PKT</small>
            </div>
        @endforeach
    </div>
</div>
<form method="POST" action="{{ route('admin.queries.reply', $conversation) }}">
    @csrf
    <textarea name="body" class="form-control mb-3" rows="4" required maxlength="5000"></textarea>
    <button type="submit" class="btn btn-brand">Add Reply</button>
</form>
@endsection
