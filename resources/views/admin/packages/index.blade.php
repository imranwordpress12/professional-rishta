@extends('layouts.admin')

@section('title', 'Package Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0">Packages</h2>
        <p class="text-muted small mb-0">Fixed order and four-package limit cannot be changed.</p>
    </div>
</div>

@foreach ($packages as $package)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
            <form action="{{ route('admin.packages.update', $package) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-3">
                        <img src="{{ route('packages.image', $package) }}" alt="{{ $package->name }}" class="img-fluid rounded-3 border" style="max-height:170px;width:100%;object-fit:cover;">
                        <label class="form-label mt-2">Replace Image</label>
                        <input type="file" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Package Name</label>
                                <input type="text" name="name" value="{{ old('name', $package->name) }}" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">PKR Price / Month</label>
                                <input type="number" step="0.01" min="0" name="price_pkr" value="{{ old('price_pkr', $package->price_pkr) }}" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">View Limit</label>
                                <input type="number" min="0" name="daily_profile_view_limit" value="{{ old('daily_profile_view_limit', $package->daily_profile_view_limit) }}" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Request Limit</label>
                                <input type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $package->daily_request_limit) }}" class="form-control" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" rows="2" class="form-control">{{ old('description', $package->description) }}</textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Features (one per line)</label>
                                <textarea name="features_text" rows="4" class="form-control">{{ old('features_text', implode("\n", $package->features ?? [])) }}</textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-brand mt-3">Save {{ $package->name }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
