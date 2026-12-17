<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\Package;
use App\Models\User;
use App\Services\CnicSecurityService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    protected static int $sequenceCounter = 1000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cnicDigits = fake()->unique()->numerify('35202#######1');
        $cnicService = app(CnicSecurityService::class);
        $seq = ++static::$sequenceCounter;

        return [
            'role' => UserRole::User,
            'registration_number' => 'PR'.$seq,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password!123'),
            'cnic_encrypted' => $cnicService->encrypt($cnicDigits),
            'cnic_hash' => $cnicService->hash($cnicDigits),
            'cnic_last4' => $cnicService->last4($cnicDigits),
            'whatsapp_number' => '92300'.fake()->numerify('#######'),
            'gender' => fake()->randomElement([Gender::Male, Gender::Female]),
            'status' => AccountStatus::PendingApproval,
            'quota_cycle' => 1,
            'profile_completed_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Admin,
            'registration_number' => null,
            'cnic_encrypted' => null,
            'cnic_hash' => null,
            'cnic_last4' => null,
            'whatsapp_number' => null,
            'gender' => null,
            'status' => AccountStatus::Active,
            'profile_completed_at' => null,
        ]);
    }

    public function active(?Package $package = null): static
    {
        return $this->state(function () use ($package): array {
            $today = Carbon::now('Asia/Karachi')->startOfDay();
            $pkg = $package ?? Package::query()->first();

            return [
                'status' => AccountStatus::Active,
                'current_package_id' => $pkg?->id,
                'subscription_starts_on' => $today->toDateString(),
                'subscription_expires_on' => $today->copy()->addMonthNoOverflow()->toDateString(),
            ];
        });
    }

    public function male(): static
    {
        return $this->state(fn (): array => ['gender' => Gender::Male]);
    }

    public function female(): static
    {
        return $this->state(fn (): array => ['gender' => Gender::Female]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => AccountStatus::Rejected,
            'rejection_reason' => 'Incomplete verification details.',
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => AccountStatus::Suspended,
            'suspension_reason' => 'Temporarily suspended for review.',
        ]);
    }

    public function inactive(string $reason = 'expired'): static
    {
        return $this->state(fn (): array => [
            'status' => AccountStatus::Inactive,
            'inactive_reason' => $reason,
        ]);
    }
}
