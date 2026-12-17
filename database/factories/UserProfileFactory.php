<?php

namespace Database\Factories;

use App\Enums\MaritalStatus;
use App\Models\Caste;
use App\Models\City;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'father_name' => fake()->name('male'),
            'mother_name' => fake()->name('female'),
            'date_of_birth' => fake()->dateTimeBetween('-35 years', '-20 years')->format('Y-m-d'),
            'marital_status' => MaritalStatus::FirstMarriage,
            'sect' => 'Sunni',
            'caste_id' => Caste::factory(),
            'education' => 'BS / Masters',
            'job_business' => 'Software Engineer',
            'monthly_income_pkr' => 85000,
            'height' => "5'8\"",
            'complexion' => 'Fair',
            'city_id' => City::factory(),
            'residential_address' => 'Private Street 12, Sample Block (Never Public)',
            'father_profession' => 'Business',
            'mother_profession' => 'Homemaker',
            'total_siblings' => 3,
            'brothers_count' => 1,
            'sisters_count' => 1,
            'sibling_position' => 1,
            'family_details' => 'Respectable educated family.',
            'partner_preferred_age' => '22-28',
            'partner_preferred_education' => 'Graduate',
            'partner_preferred_location' => 'Any Major City',
            'partner_marital_status' => MaritalStatus::FirstMarriage,
        ];
    }
}
