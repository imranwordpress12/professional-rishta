@extends('layouts.admin')

@section('title', 'Create Member — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0">Create Member</h2>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <form action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <h5 class="fw-bold border-bottom pb-2 mb-3">Account & Initial Activation</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">CNIC (13 Digits) <span class="text-danger">*</span></label>
                    <input type="text" name="cnic" value="{{ old('cnic') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Initial Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Initial Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="pending_approval" @selected(old('status') === 'pending_approval')>Pending Approval</option>
                        <option value="active" @selected(old('status') === 'active')>Active (Requires Package)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Package (Mandatory if Active)</label>
                    <select name="package_id" class="form-select">
                        <option value="">Select Package</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}" @selected((int) old('package_id') === $package->id)>{{ $package->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Profile Picture (Optional)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control">
                </div>
            </div>

            @include('partials.profile-form-fields', ['mode' => 'create', 'user' => null, 'profile' => null])

            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-dark px-4 fw-semibold">Create Member</button>
            </div>
        </form>
    </div>
</div>
@endsection
