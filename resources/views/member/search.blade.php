@extends('layouts.member')

@section('title', 'Search Members')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0">Find Members</h2>
</div>

<form method="GET" action="{{ route('member.search') }}" class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label class="form-label">City</label>
            <select name="city_id" class="form-select">
                <option value="">Any City</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? null) == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Caste / Community</label>
            <select name="caste_id" class="form-select">
                <option value="">Any Caste / Community</option>
                @foreach ($castes as $caste)
                    <option value="{{ $caste->id }}" @selected(($filters['caste_id'] ?? null) == $caste->id)>{{ $caste->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label">Min Age</label>
            <input type="number" name="min_age" min="18" max="90" value="{{ $filters['min_age'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-1">
            <label class="form-label">Max Age</label>
            <input type="number" name="max_age" min="18" max="90" value="{{ $filters['max_age'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Minimum Salary</label>
            <select name="min_salary_band" class="form-select">
                <option value="">Any</option>
                @foreach ($salaryBands as $band)
                    <option value="{{ $band['key'] }}" @selected(($filters['min_salary_band'] ?? null) === $band['key'])>{{ $band['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Maximum Salary</label>
            <select name="max_salary_band" class="form-select">
                <option value="">Any</option>
                @foreach ($salaryBands as $band)
                    <option value="{{ $band['key'] }}" @selected(($filters['max_salary_band'] ?? null) === $band['key'])>{{ $band['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-brand">Apply Filters</button>
            <a href="{{ route('member.search') }}" class="btn btn-outline-secondary">Clear Filters</a>
        </div>
    </div>
</form>

<div class="row g-3">
    @forelse ($profiles as $profileUser)
        @php($profile = $profileUser->profile)
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h5 class="fw-bold">{{ $profileUser->name }}</h5>
                    <p class="text-muted small mb-2">{{ $profile?->age ? $profile->age.' yrs' : 'Age unavailable' }} &bull; {{ $profile?->city?->name }}</p>
                    <p class="small mb-1"><strong>Education:</strong> {{ $profile?->education }}</p>
                    <p class="small mb-3"><strong>Caste / Community:</strong> {{ $profile?->caste?->name }}</p>
                    <div class="d-flex gap-2">
                        <a href="{{ route('member.profiles.show', $profileUser) }}" class="btn btn-brand btn-sm">View Profile</a>
                        @if (in_array($profileUser->id, $wishlistIds, true))
                            <form method="POST" action="{{ route('member.wishlist.destroy', $profileUser) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-heart-fill"></i></button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('member.wishlist.store', $profileUser) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-heart"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-light border">No matching profiles found. <a href="{{ route('member.search') }}">Clear Filters</a></div>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $profiles->links() }}</div>
@endsection
