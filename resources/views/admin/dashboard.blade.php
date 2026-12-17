@extends('layouts.admin')

@section('title', 'Admin Dashboard — '.config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-0">Admin Dashboard</h2>
        <p class="text-muted small mb-0">Overview of member registrations, account statuses, and reference lists.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-dark btn-sm"><i class="bi bi-person-plus me-1"></i> Create Member</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Pending Approval</div>
            <div class="fs-3 fw-bold text-warning">{{ $stats['pending_approval'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Active Members</div>
            <div class="fs-3 fw-bold text-success">{{ $stats['active'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Pending Deletion</div>
            <div class="fs-3 fw-bold text-info">{{ $stats['pending_deletion'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Failed Emails</div>
            <div class="fs-3 fw-bold text-danger">{{ $stats['failed_emails'] }}</div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.services.index') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Services</div><div class="fs-3 fw-bold">{{ $stats['services'] }}</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.queries.index') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Query Threads</div><div class="fs-3 fw-bold">{{ $stats['open_queries'] }}</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.reviews.index') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Active Reviews</div><div class="fs-3 fw-bold">{{ $stats['active_reviews'] }}</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.success-stories.index') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
            <div class="small text-muted">Pending Stories</div><div class="fs-3 fw-bold text-warning">{{ $stats['pending_stories'] }}</div>
        </div></div></a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="small text-muted">Latest Database Backup</div>
            @if ($stats['latest_backup'])
                <div class="fw-bold {{ $stats['latest_backup']->status === 'success' ? 'text-success' : 'text-danger' }}">
                    {{ ucfirst($stats['latest_backup']->status) }} — {{ $stats['latest_backup']->started_at->timezone('Asia/Karachi')->format('d M Y h:i A') }} PKT
                </div>
                @if ($stats['latest_backup']->message)
                    <div class="small text-muted">{{ $stats['latest_backup']->message }}</div>
                @endif
            @else
                <div class="text-muted">No backup run recorded.</div>
            @endif
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Recent Pending Registrations</h5>
        <a href="{{ route('admin.users.index', ['status' => 'pending_approval']) }}" class="btn btn-outline-dark btn-sm">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Reg #</th>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>City</th>
                    <th>Registered</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentPending as $pending)
                    <tr>
                        <td class="fw-bold">{{ $pending->registration_number }}</td>
                        <td>{{ $pending->name }}</td>
                        <td>{{ $pending->gender?->label() }}</td>
                        <td>{{ $pending->profile?->city?->name }}</td>
                        <td class="small text-muted">{{ $pending->created_at->timezone('Asia/Karachi')->format('d M Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.users.show', $pending->id) }}" class="btn btn-dark btn-sm">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No pending registrations.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
