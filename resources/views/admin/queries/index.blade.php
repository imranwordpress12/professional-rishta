@extends('layouts.admin')

@section('title', 'Query Conversations')

@section('content')
<h2 class="fw-bold mb-4">Query Conversations</h2>
@foreach ($conversations as $conversation)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <strong>{{ $conversation->user->name }}</strong>
                <span class="small text-muted">{{ $conversation->user->registration_number }}</span>
                <div class="small text-muted">{{ $conversation->messages->count() }} messages</div>
            </div>
            <a href="{{ route('admin.queries.show', $conversation) }}" class="btn btn-brand btn-sm">Open Thread</a>
        </div>
    </div>
@endforeach
<div>{{ $conversations->links() }}</div>
@endsection
