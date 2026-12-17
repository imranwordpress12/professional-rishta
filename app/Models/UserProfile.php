<?php

namespace App\Models;

use App\Enums\MaritalStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'father_name',
        'mother_name',
        'date_of_birth',
        'marital_status',
        'sect',
        'caste_id',
        'education',
        'job_business',
        'monthly_income_pkr',
        'height',
        'complexion',
        'city_id',
        'residential_address',
        'photo_path',
        'father_profession',
        'mother_profession',
        'total_siblings',
        'brothers_count',
        'sisters_count',
        'sibling_position',
        'family_details',
        'partner_preferred_age',
        'partner_preferred_education',
        'partner_preferred_location',
        'partner_caste_preference',
        'partner_sect_preference',
        'partner_preferred_height',
        'partner_marital_status',
        'partner_job_preference',
        'partner_family_preference',
        'partner_other_preferences',
    ];

    /**
     * DOB and full residential address must never be serialized publicly.
     *
     * @var list<string>
     */
    protected $hidden = [
        'date_of_birth',
        'residential_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'marital_status' => MaritalStatus::class,
            'partner_marital_status' => MaritalStatus::class,
            'monthly_income_pkr' => 'integer',
            'total_siblings' => 'integer',
            'brothers_count' => 'integer',
            'sisters_count' => 'integer',
            'sibling_position' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function caste(): BelongsTo
    {
        return $this->belongsTo(Caste::class);
    }

    /**
     * Calculated age in Asia/Karachi without exposing DOB publicly.
     */
    public function getAgeAttribute(): ?int
    {
        if ($this->date_of_birth === null) {
            return null;
        }

        $todayPkt = Carbon::now('Asia/Karachi')->startOfDay();

        return (int) $this->date_of_birth->copy()->startOfDay()->diffInYears($todayPkt);
    }

    public function hasMandatoryFieldsComplete(): bool
    {
        return filled($this->father_name)
            && filled($this->mother_name)
            && $this->date_of_birth !== null
            && $this->marital_status !== null
            && filled($this->sect)
            && $this->caste_id !== null
            && filled($this->education)
            && filled($this->job_business)
            && $this->monthly_income_pkr !== null
            && filled($this->height)
            && filled($this->complexion)
            && $this->city_id !== null;
    }
}
