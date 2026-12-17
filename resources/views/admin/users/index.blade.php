@extends('layouts.admin')

@section('title', 'Users & Approvals — '.config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-0">Members & Registrations</h2>
        <p class="text-muted small mb-0">Review, approve, reject, restore, suspend, update email, or soft-delete accounts.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-dark btn-sm"><i class="bi bi-person-plus me-1"></i> Create Member</a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search (PR #, Name, Email)</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="gender" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach (\App\Enums\Gender::cases() as $gender)
                        <option value="{{ $gender->value }}" @selected(request('gender') === $gender->value)>{{ $gender->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Reg #</th>
                    <th>Name & Email</th>
                    <th>Gender / City</th>
                    <th>Package</th>
                    <th>Expiry</th>
                    <th>Status</th>
                    <th class="text-end">Manage</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $member)
                    <tr>
                        <td class="fw-bold">{{ $member->registration_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $member->name }}</div>
                            <div class="small text-muted">{{ $member->email }}</div>
                        </td>
                        <td class="small">{{ $member->gender?->label() }} &bull; {{ $member->profile?->city?->name }}</td>
                        <td class="small">{{ $member->currentPackage?->name ?? 'Unassigned' }}</td>
                        <td class="small">{{ $member->subscription_expires_on?->format('d M Y') ?? '—' }}</td>
                        <td><span class="badge {{ $member->status->badgeClass() }}">{{ $member->status->label() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.users.show', $member->id) }}" class="btn btn-outline-dark btn-sm">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $users->links() }}</div>
</div>
@endsection
