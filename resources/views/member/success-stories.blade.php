@extends('layouts.member')

@section('title', 'My Success Story')

@section('content')
<h2 class="fw-bold mb-4">My Success Story</h2>

@if ($story)
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <h3 class="h5 fw-bold">{{ $story->title }}</h3>
                <span class="badge {{ $story->status === 'published' ? 'bg-success' : ($story->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                    {{ ucfirst($story->status) }}
                </span>
            </div>
            <p>{{ $story->description }}</p>
            <p class="fw-semibold">{{ $story->couple_names }}</p>
            @if ($story->status === 'rejected')
                <div class="alert alert-danger">Rejected permanently and cannot be edited or resubmitted. Reason: {{ $story->rejection_reason ?: 'Not specified' }}</div>
            @elseif ($story->status === 'published')
                <div class="alert alert-success">Published. Request changes from Admin.</div>
            @else
                <form method="POST" action="{{ route('member.success-stories.update', $story) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    @include('member.partials-success-story-fields', ['story' => $story])
                    <button type="submit" class="btn btn-brand">Update Pending Story</button>
                </form>
            @endif
        </div>
    </div>
@else
    <form method="POST" action="{{ route('member.success-stories.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            @include('member.partials-success-story-fields', ['story' => null])
            <button type="submit" class="btn btn-brand">Submit for Approval</button>
        </div>
    </form>
@endif
@endsection
