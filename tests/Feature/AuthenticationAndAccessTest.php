<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Package;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_active_member_logs_in_with_registration_number_and_password_not_cnic(): void
    {
        $package = Package::query()->firstOrFail();
        $user = User::factory()->active($package)->create([
            'registration_number' => 'PR1',
            'password' => Hash::make('MySecret123'),
        ]);
        UserProfile::factory()->for($user)->create();

        $this->post(route('login.authenticate'), [
            'registration_number' => 'PR1',
            'password' => '3520212345671',
        ])->assertSessionHasErrors('registration_number');

        $this->post(route('login.authenticate'), [
            'registration_number' => 'pr1',
            'password' => 'MySecret123',
        ])->assertRedirect(route('member.dashboard'));

        $this->get(route('member.dashboard'))->assertOk()->assertSee('PR1');
    }

    public function test_non_active_statuses_cannot_access_dashboard(): void
    {
        foreach ([AccountStatus::PendingApproval, AccountStatus::Rejected, AccountStatus::Inactive, AccountStatus::PendingDeletion] as $status) {
            $user = User::factory()->create([
                'status' => $status,
                'password' => Hash::make('MySecret123'),
            ]);

            $this->post(route('login.authenticate'), [
                'registration_number' => $user->registration_number,
                'password' => 'MySecret123',
            ])->assertSessionHasErrors('registration_number');

            $this->assertGuest();
        }
    }

    public function test_expired_active_member_is_marked_inactive_and_blocked_at_login(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 0, 1, 0, 'Asia/Karachi'));

        $package = Package::query()->firstOrFail();
        $user = User::factory()->create([
            'status' => AccountStatus::Active,
            'current_package_id' => $package->id,
            'subscription_starts_on' => '2026-11-15',
            'subscription_expires_on' => '2026-12-15',
            'password' => Hash::make('MySecret123'),
        ]);

        $this->post(route('login.authenticate'), [
            'registration_number' => $user->registration_number,
            'password' => 'MySecret123',
        ])->assertSessionHasErrors('registration_number');

        $this->assertSame(AccountStatus::Inactive, $user->fresh()->status);
        $this->assertGuest();

        Carbon::setTestNow();
    }

    public function test_suspended_user_is_restricted_and_non_admin_cannot_access_admin_panel(): void
    {
        $package = Package::query()->firstOrFail();
        $suspended = User::factory()->suspended()->create([
            'current_package_id' => $package->id,
            'subscription_expires_on' => now('Asia/Karachi')->addDays(10)->toDateString(),
            'password' => Hash::make('MySecret123'),
        ]);

        $this->post(route('login.authenticate'), [
            'registration_number' => $suspended->registration_number,
            'password' => 'MySecret123',
        ])->assertRedirect(route('member.suspended'));

        $this->get(route('member.dashboard'))->assertRedirect(route('member.suspended'));
        $this->get(route('member.profile.edit'))->assertRedirect(route('member.suspended'));
        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}
