@extends('layouts.admin')

@section('title', 'Success Stories')

@section('content')
<h2 class="fw-bold mb-4">Success Stories</h2>
@foreach ($stories as $story)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <h3 class="h5 fw-bold">{{ $story->title }}</h3>
                <span class="badge {{ $story->status === 'published' ? 'bg-success' : ($story->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($story->status) }}</span>
            </div>
            <p class="fw-semibold">{{ $story->couple_names }} — {{ $story->user->name }}</p>
            <p>{{ $story->description }}</p>

            @if ($story->status === 'pending')
                <form method="POST" action="{{ route('admin.success-stories.publish', $story) }}" class="mb-2" onsubmit="return confirm('Are you sure both members of the couple have given consent to publish their names, story and photo (if provided)?');">
                    @csrf
                    <input type="hidden" name="consent_confirmed" value="1">
                    <button type="submit" class="btn btn-success btn-sm">Confirm & Publish</button>
                </form>
                <form method="POST" action="{{ route('admin.success-stories.reject', $story) }}" class="mb-2">
                    @csrf
                    <div class="input-group input-group-sm">
                        <input type="text" name="reason" class="form-control" placeholder="Optional rejection reason">
                        <button type="submit" class="btn btn-outline-danger">Reject Permanently</button>
                    </div>
                </form>
            @endif

            @if ($story->status === 'published')
                <form method="POST" action="{{ route('admin.success-stories.update', $story) }}" enctype="multipart/form-data" class="border-top pt-3">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-4"><input type="text" name="title" value="{{ $story->title }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><input type="text" name="couple_names" value="{{ $story->couple_names }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><input type="file" name="photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
                        <div class="col-12"><textarea name="description" class="form-control form-control-sm" rows="3" required>{{ $story->description }}</textarea></div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm mt-2">Save Published Story</button>
                </form>
                <form method="POST" action="{{ route('admin.success-stories.destroy', $story) }}" class="mt-2" onsubmit="return confirm('Permanently Delete Success Story? Are you sure you want to permanently delete this Success Story? This action will also delete its uploaded media and cannot be undone.');">
                    @csrf @method('DELETE')
                    <input type="hidden" name="confirm_permanent_delete" value="1">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Permanently Delete</button>
                </form>
            @endif
        </div>
    </div>
@endforeach
<div>{{ $stories->links() }}</div>
@endsection
