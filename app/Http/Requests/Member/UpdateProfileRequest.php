<?php

namespace App\Http\Requests\Member;

use App\Enums\MaritalStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isActiveMember();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxDob = Carbon::now('Asia/Karachi')->subYears(18)->toDateString();

        return [
            'name' => ['required', 'string', 'max:150'],
            'whatsapp_number' => ['required', 'string', 'regex:/^\+?[0-9\-\s]{10,18}$/'],
            'father_name' => ['required', 'string', 'max:150'],
            'mother_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.$maxDob],
            'marital_status' => ['required', Rule::enum(MaritalStatus::class)],
            'sect' => ['required', 'string', 'max:100'],
            'caste_id' => ['required', 'integer', Rule::exists('castes', 'id')->where('is_active', true)],
            'education' => ['required', 'string', 'max:150'],
            'job_business' => ['required', 'string', 'max:150'],
            'monthly_income_pkr' => ['required', 'integer', 'min:0', 'max:100000000'],
            'height' => ['required', 'string', 'max:30'],
            'complexion' => ['required', 'string', 'max:50'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'residential_address' => ['nullable', 'string', 'max:1000'],

            'father_profession' => ['nullable', 'string', 'max:150'],
            'mother_profession' => ['nullable', 'string', 'max:150'],
            'total_siblings' => ['nullable', 'integer', 'min:0', 'max:30'],
            'brothers_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'sisters_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'sibling_position' => ['nullable', 'integer', 'min:1', 'max:30'],
            'family_details' => ['nullable', 'string', 'max:2000'],

            'partner_preferred_age' => ['nullable', 'string', 'max:50'],
            'partner_preferred_education' => ['nullable', 'string', 'max:150'],
            'partner_preferred_location' => ['nullable', 'string', 'max:150'],
            'partner_caste_preference' => ['nullable', 'string', 'max:150'],
            'partner_sect_preference' => ['nullable', 'string', 'max:100'],
            'partner_preferred_height' => ['nullable', 'string', 'max:50'],
            'partner_marital_status' => ['nullable', Rule::enum(MaritalStatus::class)],
            'partner_job_preference' => ['nullable', 'string', 'max:150'],
            'partner_family_preference' => ['nullable', 'string', 'max:2000'],
            'partner_other_preferences' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
