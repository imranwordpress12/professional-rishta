@php
    $p = $profile ?? null;
    $u = $user ?? null;
    $isEdit = $mode === 'edit';
    $maritalOptions = \App\Enums\MaritalStatus::cases();
@endphp

<h5 class="fw-bold border-bottom pb-2 mb-3">1. Personal Information</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" value="{{ old('name', $u?->name) }}" class="form-control" required>
    </div>

    @if (! $isEdit)
        <div class="col-md-6">
            <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
            <select name="gender" class="form-select" required>
                <option value="">Select Gender</option>
                @foreach (\App\Enums\Gender::cases() as $gender)
                    <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ $gender->label() }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-md-6">
        <label class="form-label fw-semibold">Father's Name <span class="text-danger">*</span></label>
        <input type="text" name="father_name" value="{{ old('father_name', $p?->father_name) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Mother's Name <span class="text-danger">*</span></label>
        <input type="text" name="mother_name" value="{{ old('mother_name', $p?->mother_name) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $p?->date_of_birth?->format('Y-m-d')) }}" class="form-control" required>
        <div class="form-text">DOB is kept private; only your calculated age is shown.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Marital Status <span class="text-danger">*</span></label>
        <select name="marital_status" class="form-select" required>
            <option value="">Select Status</option>
            @foreach ($maritalOptions as $status)
                <option value="{{ $status->value }}" @selected(old('marital_status', $p?->marital_status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Sect <span class="text-danger">*</span></label>
        <input type="text" name="sect" value="{{ old('sect', $p?->sect) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Caste / Community <span class="text-danger">*</span></label>
        <select name="caste_id" class="form-select" required>
            <option value="">Select Caste / Community</option>
            @foreach ($castes as $caste)
                <option value="{{ $caste->id }}" @selected((int) old('caste_id', $p?->caste_id) === $caste->id)>{{ $caste->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Education / Qualification <span class="text-danger">*</span></label>
        <input type="text" name="education" value="{{ old('education', $p?->education) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Job / Business <span class="text-danger">*</span></label>
        <input type="text" name="job_business" value="{{ old('job_business', $p?->job_business) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Monthly Income (PKR) <span class="text-danger">*</span></label>
        <input type="number" name="monthly_income_pkr" min="0" value="{{ old('monthly_income_pkr', $p?->monthly_income_pkr) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Height <span class="text-danger">*</span></label>
        <input type="text" name="height" value="{{ old('height', $p?->height) }}" placeholder="e.g., 5'8&quot;" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Complexion <span class="text-danger">*</span></label>
        <input type="text" name="complexion" value="{{ old('complexion', $p?->complexion) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Current City <span class="text-danger">*</span></label>
        <select name="city_id" class="form-select" required>
            <option value="">Select City</option>
            @foreach ($cities as $city)
                <option value="{{ $city->id }}" @selected((int) old('city_id', $p?->city_id) === $city->id)>{{ $city->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">WhatsApp Number <span class="text-danger">*</span></label>
        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $u?->whatsapp_number) }}" placeholder="+923001234567" class="form-control" required>
        <div class="form-text">Hidden from other members until a connection request is accepted.</div>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Complete Residential Address (Strictly Private)</label>
        <textarea name="residential_address" rows="2" class="form-control">{{ old('residential_address', $p?->residential_address) }}</textarea>
        <div class="form-text">Never disclosed publicly or to connected members.</div>
    </div>
</div>

<h5 class="fw-bold border-bottom pb-2 mb-3">2. Family Information</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Father's Profession</label>
        <input type="text" name="father_profession" value="{{ old('father_profession', $p?->father_profession) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Mother's Profession</label>
        <input type="text" name="mother_profession" value="{{ old('mother_profession', $p?->mother_profession) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Total Siblings</label>
        <input type="number" name="total_siblings" min="0" max="30" value="{{ old('total_siblings', $p?->total_siblings) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Number of Brothers</label>
        <input type="number" name="brothers_count" min="0" max="30" value="{{ old('brothers_count', $p?->brothers_count) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Number of Sisters</label>
        <input type="number" name="sisters_count" min="0" max="30" value="{{ old('sisters_count', $p?->sisters_count) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold">Your Number Among Siblings</label>
        <input type="number" name="sibling_position" min="1" max="30" value="{{ old('sibling_position', $p?->sibling_position) }}" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Any Important Family Details</label>
        <textarea name="family_details" rows="2" class="form-control">{{ old('family_details', $p?->family_details) }}</textarea>
    </div>
</div>

<h5 class="fw-bold border-bottom pb-2 mb-3">3. Required Partner Information</h5>
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-semibold">Preferred Age</label>
        <input type="text" name="partner_preferred_age" value="{{ old('partner_preferred_age', $p?->partner_preferred_age) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Preferred Education</label>
        <input type="text" name="partner_preferred_education" value="{{ old('partner_preferred_education', $p?->partner_preferred_education) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Preferred City / Country</label>
        <input type="text" name="partner_preferred_location" value="{{ old('partner_preferred_location', $p?->partner_preferred_location) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Caste / Community Preference</label>
        <input type="text" name="partner_caste_preference" value="{{ old('partner_caste_preference', $p?->partner_caste_preference) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Sect Preference</label>
        <input type="text" name="partner_sect_preference" value="{{ old('partner_sect_preference', $p?->partner_sect_preference) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Preferred Height</label>
        <input type="text" name="partner_preferred_height" value="{{ old('partner_preferred_height', $p?->partner_preferred_height) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Preferred Marital Status</label>
        <select name="partner_marital_status" class="form-select">
            <option value="">Any / No Preference</option>
            @foreach ($maritalOptions as $status)
                <option value="{{ $status->value }}" @selected(old('partner_marital_status', $p?->partner_marital_status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Job / Business Preference</label>
        <input type="text" name="partner_job_preference" value="{{ old('partner_job_preference', $p?->partner_job_preference) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Any Family Preference</label>
        <textarea name="partner_family_preference" rows="2" class="form-control">{{ old('partner_family_preference', $p?->partner_family_preference) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Other Important Requirements or Preferences</label>
        <textarea name="partner_other_preferences" rows="2" class="form-control">{{ old('partner_other_preferences', $p?->partner_other_preferences) }}</textarea>
    </div>
</div>
