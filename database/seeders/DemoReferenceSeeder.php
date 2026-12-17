<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\Caste;
use App\Models\City;
use App\Models\Package;
use App\Models\RegistrationSequence;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoReferenceSeeder extends Seeder
{
    /**
     * Local demo seed data only. Clearly marked as demo placeholders (RULES.md §7, §19).
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        RegistrationSequence::query()->firstOrCreate(
            ['name' => 'member_registration'],
            ['last_number' => 0]
        );

        // Clearly labeled sample cities for local demo only
        $demoCities = ['Lahore (Demo)', 'Karachi (Demo)', 'Islamabad (Demo)'];
        foreach ($demoCities as $index => $cityName) {
            City::query()->firstOrCreate(
                ['name' => $cityName],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        // Clearly labeled sample castes/communities for local demo only
        $demoCastes = ['Demo Community A', 'Demo Community B', 'Demo Community C'];
        foreach ($demoCastes as $index => $casteName) {
            Caste::query()->firstOrCreate(
                ['name' => $casteName],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        // Seed a clearly labeled local-only demo Admin if no Admin was configured via .env
        if (app()->environment('local') && ! User::query()->where('role', UserRole::Admin)->exists()) {
            $demoAdmin = new User([
                'name' => 'Demo Local Admin',
                'email' => 'demo-admin@local.test',
                'password' => Hash::make('DemoAdmin!LocalOnly123'),
            ]);
            $demoAdmin->role = UserRole::Admin;
            $demoAdmin->status = AccountStatus::Active;
            $demoAdmin->save();

            $this->command?->info('Local demo Admin created: demo-admin@local.test / DemoAdmin!LocalOnly123 (LOCAL DEMO ONLY)');
        }

        if (app()->environment('local') && ! User::query()->where('registration_number', 'PR9001')->exists()) {
            $today = Carbon::now('Asia/Karachi')->startOfDay();
            $package = Package::query()->orderBy('display_order')->first();

            $demoMember = new User([
                'name' => 'Demo Member',
                'email' => 'demo-member@local.test',
                'password' => Hash::make('DemoMember!LocalOnly123'),
                'whatsapp_number' => '923001234567',
                'gender' => Gender::Male,
            ]);
            $demoMember->role = UserRole::User;
            $demoMember->registration_number = 'PR9001';
            $demoMember->status = AccountStatus::Active;
            $demoMember->current_package_id = $package?->id;
            $demoMember->subscription_starts_on = $today->toDateString();
            $demoMember->subscription_expires_on = $today->copy()->addMonthNoOverflow()->toDateString();
            $demoMember->quota_cycle = 1;
            $demoMember->profile_completed_at = $today;
            $demoMember->save();

            UserProfile::query()->create([
                'user_id' => $demoMember->id,
                'father_name' => 'Demo Father',
                'mother_name' => 'Demo Mother',
                'date_of_birth' => '1995-06-15',
                'marital_status' => 'first_marriage',
                'sect' => 'Demo Sect',
                'caste_id' => Caste::query()->where('name', 'Demo Community A')->value('id'),
                'education' => 'Demo Degree',
                'job_business' => 'Demo Profession',
                'monthly_income_pkr' => 85000,
                'height' => "5'8\"",
                'complexion' => 'Fair',
                'city_id' => City::query()->where('name', 'Lahore (Demo)')->value('id'),
                'residential_address' => 'Demo address - never public',
            ]);

            $this->command?->info('Local demo Member created: PR9001 / DemoMember!LocalOnly123 (LOCAL DEMO ONLY)');
        }
    }
}
