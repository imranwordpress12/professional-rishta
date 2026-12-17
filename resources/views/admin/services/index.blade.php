@extends('layouts.admin')

@section('title', 'Services')

@section('content')
<h2 class="fw-bold mb-4">Services</h2>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.services.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Service Name" required></div>
                <div class="col-md-4"><input type="text" name="short_description" class="form-control" placeholder="Short Description" required maxlength="500"></div>
                <div class="col-md-2"><input type="number" name="display_order" class="form-control" value="0" min="0" required></div>
                <div class="col-md-2"><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required></div>
                <div class="col-12"><textarea name="detailed_description" class="form-control" rows="3" placeholder="Detailed Description" required></textarea></div>
            </div>
            <button type="submit" class="btn btn-brand mt-3">Add Service</button>
        </form>
    </div>
</div>

@foreach ($services as $service)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.services.update', $service) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-3"><input type="text" name="name" value="{{ $service->name }}" class="form-control" required></div>
                    <div class="col-md-4"><input type="text" name="short_description" value="{{ $service->short_description }}" class="form-control" maxlength="500" required></div>
                    <div class="col-md-2"><input type="number" name="display_order" value="{{ $service->display_order }}" class="form-control" min="0" required></div>
                    <div class="col-md-3"><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
                    <div class="col-12"><textarea name="detailed_description" class="form-control" rows="3" required>{{ $service->detailed_description }}</textarea></div>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm mt-3">Save</button>
            </form>
            <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="mt-2" onsubmit="return confirm('Remove this service?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
