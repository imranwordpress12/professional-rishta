@extends('layouts.admin')

@section('title', 'Manage Cities — '.config('app.name'))

@section('content')
<h2 class="fw-bold mb-3">Cities Management</h2>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add City</h5>
                <form action="{{ route('admin.cities.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">City Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Sort Order</label>
                        <input type="number" name="sort_order" value="0" min="0" class="form-control">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newCityActive" checked>
                        <label class="form-check-label" for="newCityActive">Active</label>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Add City</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>City</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cities as $city)
                            <tr>
                                <td colspan="4" class="p-2">
                                    <form action="{{ route('admin.cities.update', $city) }}" method="POST" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-5">
                                            <input type="text" name="name" value="{{ $city->name }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" name="sort_order" value="{{ $city->sort_order }}" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($city->is_active)>
                                                <label class="form-check-label small">Active</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3 text-end d-flex justify-content-end gap-1">
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Save</button>
                                        </div>
                                    </form>
                                    <form action="{{ route('admin.cities.destroy', $city) }}" method="POST" class="mt-1 text-end" onsubmit="return confirm('Delete this city?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger btn-sm p-0 text-decoration-none">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $cities->links() }}</div>
        </div>
    </div>
</div>
@endsection
