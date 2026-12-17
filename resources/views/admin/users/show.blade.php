@extends('layouts.admin')

@section('title', $member->registration_number.' — '.config('app.name'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-0">{{ $member->name }} <span class="badge bg-dark">{{ $member->registration_number }}</span></h2>
        <span class="badge {{ $member->status->badgeClass() }} mt-1">{{ $member->status->label() }}</span>
    </div>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Back to Members</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ route('member.profile.photo.show', $member) }}?v={{ $member->profile?->updated_at?->timestamp }}" alt="Photo" class="profile-avatar-frame">
                    <div>
                        <div class="fw-bold">{{ $member->name }}</div>
                        <div class="small text-muted">{{ $member->gender?->label() }} &bull; Age {{ $member->profile?->age ?? 'N/A' }}</div>
                        <div class="small text-muted">CNIC: <code>{{ $decryptedCnic }}</code></div>
                        <div class="small text-muted">WhatsApp: {{ $member->whatsapp_number }}</div>
                    </div>
                </div>

                @if (filled($member->profile?->photo_path))
                    <form action="{{ route('admin.users.photo.remove', $member->id) }}" method="POST" class="mb-3" onsubmit="return confirm('Remove this profile picture and notify the user?');">
                        @csrf
                        @method('DELETE')
                        <div class="input-group input-group-sm">
                            <input type="text" name="reason" placeholder="Optional removal reason" class="form-control">
                            <button type="submit" class="btn btn-outline-danger">Remove Photo</button>
                        </div>
                    </form>
                @endif

                <hr>
                <h6 class="fw-bold">Update Email Address</h6>
                <form action="{{ route('admin.users.email.update', $member->id) }}" method="POST" class="d-flex gap-2">
                    @csrf
                    @method('PUT')
                    <input type="email" name="email" value="{{ old('email', $member->email) }}" class="form-control form-control-sm" required>
                    <button type="submit" class="btn btn-dark btn-sm">Update</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Account Lifecycle Actions</h5>

                @if (in_array($member->status, [\App\Enums\AccountStatus::PendingApproval, \App\Enums\AccountStatus::Rejected], true))
                    <form action="{{ route('admin.users.approve', $member->id) }}" method="POST" class="p-3 bg-light rounded-3 border mb-3">
                        @csrf
                        <h6 class="fw-bold text-success">Approve & Assign Mandatory Package</h6>
                        <div class="mb-2">
                            <select name="package_id" class="form-select form-select-sm" required>
                                <option value="">Select Package</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}">{{ $package->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="notes" placeholder="Optional notes" class="form-control form-control-sm">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">Approve & Activate</button>
                    </form>
                @endif

                @if ($member->status === \App\Enums\AccountStatus::PendingApproval)
                    <form action="{{ route('admin.users.reject', $member->id) }}" method="POST" class="p-3 bg-light rounded-3 border mb-3">
                        @csrf
                        <h6 class="fw-bold text-danger">Reject Registration</h6>
                        <div class="mb-2">
                            <input type="text" name="rejection_reason" placeholder="Rejection reason (optional)" class="form-control form-control-sm">
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Reject Registration</button>
                    </form>
                @endif

                @if ($member->status === \App\Enums\AccountStatus::Rejected)
                    <form action="{{ route('admin.users.restore', $member->id) }}" method="POST" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-sm w-100 fw-semibold">Restore to Pending Approval (Keep {{ $member->registration_number }})</button>
                    </form>
                @endif

                @if ($member->status === \App\Enums\AccountStatus::Active)
                    <form action="{{ route('admin.users.suspend', $member->id) }}" method="POST" class="p-3 bg-light rounded-3 border mb-3">
                        @csrf
                        <h6 class="fw-bold">Suspend Account</h6>
                        <input type="text" name="suspension_reason" placeholder="Reason (optional)" class="form-control form-control-sm mb-2">
                        <button type="submit" class="btn btn-dark btn-sm w-100">Suspend Account</button>
                    </form>

                    <form action="{{ route('admin.users.package-change', $member->id) }}" method="POST" class="p-3 bg-light rounded-3 border mb-3">
                        @csrf
                        <h6 class="fw-bold">Change Package</h6>
                        <select name="package_id" class="form-select form-select-sm mb-2" required>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" @selected($member->current_package_id === $package->id)>{{ $package->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Optional change notes" class="form-control form-control-sm mb-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100" onclick="return confirm('Change package now? This starts a new cycle and resets daily usage immediately.');">
                            Change Package & Reset Usage
                        </button>
                    </form>
                @endif

                @if (in_array($member->status, [\App\Enums\AccountStatus::Suspended, \App\Enums\AccountStatus::Inactive], true))
                    <form action="{{ route('admin.users.reactivate', $member->id) }}" method="POST" class="p-3 bg-light rounded-3 border mb-3">
                        @csrf
                        <h6 class="fw-bold text-success">Reactivate Account</h6>
                        <select name="package_id" class="form-select form-select-sm mb-2">
                            <option value="">Keep current / select package if expired</option>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" @selected($member->current_package_id === $package->id)>{{ $package->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-success btn-sm w-100">Reactivate</button>
                    </form>
                @endif

                @if ($member->status === \App\Enums\AccountStatus::PendingDeletion)
                    <div class="p-3 bg-info-subtle rounded-3 border mb-3">
                        <h6 class="fw-bold">Pending Account Deletion Request</h6>
                        <div class="d-flex gap-2">
                            <form action="{{ route('admin.users.deletion.approve', $member->id) }}" method="POST" class="flex-fill">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm w-100">Approve Closure (Inactive)</button>
                            </form>
                            <form action="{{ route('admin.users.deletion.reject', $member->id) }}" method="POST" class="flex-fill">
                                @csrf
                                <button type="submit" class="btn btn-outline-dark btn-sm w-100">Reject & Retain</button>
                            </form>
                        </div>
                    </div>
                @endif

                @if (! $member->trashed())
                    <form action="{{ route('admin.users.destroy', $member->id) }}" method="POST" onsubmit="return confirm('Soft-delete this user? Records will remain retained in Admin history.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Soft-Delete User</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        @if ($acceptedConnections->isNotEmpty())
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Accepted Connections</h5>
                    @foreach ($acceptedConnections as $connection)
                        @php($other = $connection->sender_id === $member->id ? $connection->recipient : $connection->sender)
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                            <div>
                                <strong>{{ $other->name }}</strong>
                                <span class="small text-muted">{{ $other->registration_number }}</span>
                            </div>
                            <form action="{{ route('admin.connections.remove', $connection) }}" method="POST" onsubmit="return confirm('Remove this accepted connection and revoke WhatsApp access?');">
                                @csrf
                                <input type="hidden" name="reason" value="Removed by Admin">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Remove Connection</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Profile Details</h5>
                @if ($member->profile)
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>Father's Name:</strong> {{ $member->profile->father_name }}</div>
                        <div class="col-md-6"><strong>Mother's Name:</strong> {{ $member->profile->mother_name }}</div>
                        <div class="col-md-6"><strong>DOB (Private):</strong> {{ $member->profile->date_of_birth?->format('d M Y') }} (Age {{ $member->profile->age }})</div>
                        <div class="col-md-6"><strong>Marital Status:</strong> {{ $member->profile->marital_status?->label() }}</div>
                        <div class="col-md-6"><strong>Sect:</strong> {{ $member->profile->sect }}</div>
                        <div class="col-md-6"><strong>Caste / Community:</strong> {{ $member->profile->caste?->name }}</div>
                        <div class="col-md-6"><strong>Education:</strong> {{ $member->profile->education }}</div>
                        <div class="col-md-6"><strong>Job / Business:</strong> {{ $member->profile->job_business }}</div>
                        <div class="col-md-6"><strong>Monthly Income:</strong> PKR {{ number_format((int) $member->profile->monthly_income_pkr) }}</div>
                        <div class="col-md-6"><strong>Height / Complexion:</strong> {{ $member->profile->height }} / {{ $member->profile->complexion }}</div>
                        <div class="col-md-6"><strong>City:</strong> {{ $member->profile->city?->name }}</div>
                        <div class="col-12"><strong>Residential Address (Admin Only):</strong> {{ $member->profile->residential_address ?: '—' }}</div>
                    </div>
                    <hr>
                    <h6 class="fw-bold">Family Information</h6>
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>Father's Profession:</strong> {{ $member->profile->father_profession ?: '—' }}</div>
                        <div class="col-md-6"><strong>Mother's Profession:</strong> {{ $member->profile->mother_profession ?: '—' }}</div>
                        <div class="col-md-3"><strong>Siblings:</strong> {{ $member->profile->total_siblings ?? '—' }}</div>
                        <div class="col-md-3"><strong>Brothers:</strong> {{ $member->profile->brothers_count ?? '—' }}</div>
                        <div class="col-md-3"><strong>Sisters:</strong> {{ $member->profile->sisters_count ?? '—' }}</div>
                        <div class="col-md-3"><strong>Position:</strong> {{ $member->profile->sibling_position ?? '—' }}</div>
                        <div class="col-12"><strong>Family Details:</strong> {{ $member->profile->family_details ?: '—' }}</div>
                    </div>
                    <hr>
                    <h6 class="fw-bold">Required Partner Preferences</h6>
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>Preferred Age:</strong> {{ $member->profile->partner_preferred_age ?: '—' }}</div>
                        <div class="col-md-6"><strong>Preferred Education:</strong> {{ $member->profile->partner_preferred_education ?: '—' }}</div>
                        <div class="col-md-6"><strong>Preferred City/Country:</strong> {{ $member->profile->partner_preferred_location ?: '—' }}</div>
                        <div class="col-md-6"><strong>Caste Preference:</strong> {{ $member->profile->partner_caste_preference ?: '—' }}</div>
                        <div class="col-md-6"><strong>Sect Preference:</strong> {{ $member->profile->partner_sect_preference ?: '—' }}</div>
                        <div class="col-md-6"><strong>Preferred Height:</strong> {{ $member->profile->partner_preferred_height ?: '—' }}</div>
                        <div class="col-md-6"><strong>Marital Status Pref:</strong> {{ $member->profile->partner_marital_status?->label() ?? '—' }}</div>
                        <div class="col-md-6"><strong>Job Preference:</strong> {{ $member->profile->partner_job_preference ?: '—' }}</div>
                        <div class="col-12"><strong>Family Preference:</strong> {{ $member->profile->partner_family_preference ?: '—' }}</div>
                        <div class="col-12"><strong>Other Preferences:</strong> {{ $member->profile->partner_other_preferences ?: '—' }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
