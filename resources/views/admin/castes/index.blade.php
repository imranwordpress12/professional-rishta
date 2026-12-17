@extends('layouts.admin')

@section('title', 'Manage Castes / Communities — '.config('app.name'))

@section('content')
<h2 class="fw-bold mb-3">Castes / Communities Management</h2>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Caste / Community</h5>
                <form action="{{ route('admin.castes.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Sort Order</label>
                        <input type="number" name="sort_order" value="0" min="0" class="form-control">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newCasteActive" checked>
                        <label class="form-check-label" for="newCasteActive">Active</label>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Add Caste / Community</button>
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
                            <th>Name</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($castes as $caste)
                            <tr>
                                <td colspan="4" class="p-2">
                                    <form action="{{ route('admin.castes.update', $caste) }}" method="POST" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-5">
                                            <input type="text" name="name" value="{{ $caste->name }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" name="sort_order" value="{{ $caste->sort_order }}" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($caste->is_active)>
                                                <label class="form-check-label small">Active</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3 text-end">
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Save</button>
                                        </div>
                                    </form>
                                    <form action="{{ route('admin.castes.destroy', $caste) }}" method="POST" class="mt-1 text-end" onsubmit="return confirm('Delete this caste/community?');">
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
            <div class="card-footer bg-white">{{ $castes->links() }}</div>
        </div>
    </div>
</div>
@endsection
