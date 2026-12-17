@extends('layouts.member')

@section('title', 'Requests & Connections')

@section('content')
<h2 class="fw-bold mb-4">Requests & Connections</h2>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white fw-bold">Received Pending Requests</div>
    <div class="card-body">
        @forelse ($receivedPending as $requestItem)
            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div><strong>{{ $requestItem->sender->name }}</strong> <span class="text-muted small">({{ $requestItem->sender->registration_number }})</span></div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('member.requests.accept', $requestItem) }}">
                        @csrf <button class="btn btn-success btn-sm">Accept</button>
                    </form>
                    <form method="POST" action="{{ route('member.requests.reject', $requestItem) }}">
                        @csrf <button class="btn btn-outline-danger btn-sm">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-muted small mb-0">No pending received requests.</p>
        @endforelse
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white fw-bold">Sent Requests</div>
    <div class="card-body">
        @forelse ($sentRequests as $requestItem)
            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div><strong>{{ $requestItem->recipient->name }}</strong> <span class="badge {{ $requestItem->status->badgeClass() }}">{{ $requestItem->status->label() }}</span></div>
                @if ($requestItem->status->value === 'pending')
                    <form method="POST" action="{{ route('member.requests.cancel', $requestItem) }}">
                        @csrf <button class="btn btn-outline-secondary btn-sm">Cancel</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted small mb-0">No sent requests.</p>
        @endforelse
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white fw-bold">Accepted Connections</div>
    <div class="card-body">
        @forelse ($acceptedConnections as $item)
            <div class="border-bottom py-2">
                <strong>{{ $item['other']->name }}</strong>
                @if ($item['can_view_whatsapp'])
                    <a class="btn btn-success btn-sm ms-2" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $item['other']->whatsapp_number) }}">WhatsApp</a>
                @else
                    <span class="badge bg-secondary ms-2">WhatsApp temporarily unavailable</span>
                @endif
            </div>
        @empty
            <p class="text-muted small mb-0">No accepted connections.</p>
        @endforelse
    </div>
</div>
@endsection
