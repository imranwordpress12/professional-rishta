<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Mail\AccountApprovedMail;
use App\Mail\AccountRejectedMail;
use App\Models\Caste;
use App\Models\City;
use App\Models\Package;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminUserLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_admin_approval_requires_package_and_activates_with_email(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['registration_number' => 'PR1']);
        UserProfile::factory()->for($member)->create();
        $package = Package::query()->where('slug', 'royal')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.users.approve', $member->id), [])
            ->assertSessionHasErrors('package_id');

        $this->actingAs($admin)
            ->post(route('admin.users.approve', $member->id), ['package_id' => $package->id])
            ->assertSessionHas('status');

        $member->refresh();
        $this->assertSame(AccountStatus::Active, $member->status);
        $this->assertSame($package->id, $member->current_package_id);
        $this->assertNotNull($member->subscription_expires_on);

        Mail::assertSent(AccountApprovedMail::class);
    }

    public function test_admin_reject_and_restore_preserves_original_pr_number(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['registration_number' => 'PR5']);

        $this->actingAs($admin)
            ->post(route('admin.users.reject', $member->id), ['rejection_reason' => 'Unclear details'])
            ->assertSessionHas('status');

        $this->assertSame(AccountStatus::Rejected, $member->fresh()->status);
        Mail::assertSent(AccountRejectedMail::class);

        $this->actingAs($admin)
            ->post(route('admin.users.restore', $member->id))
            ->assertSessionHas('status');

        $restored = $member->fresh();
        $this->assertSame(AccountStatus::PendingApproval, $restored->status);
        $this->assertSame('PR5', $restored->registration_number);
    }

    public function test_admin_email_update_blocks_duplicate_and_keeps_old_email(): void
    {
        $admin = User::factory()->admin()->create();
        $memberA = User::factory()->create(['email' => 'a@example.test']);
        $memberB = User::factory()->create(['email' => 'b@example.test']);

        $this->actingAs($admin)
            ->put(route('admin.users.email.update', $memberB->id), ['email' => 'a@example.test'])
            ->assertSessionHasErrors([
                'email' => 'This email address is already registered with another account.',
            ]);

        $this->assertSame('b@example.test', $memberB->fresh()->email);

        $this->actingAs($admin)
            ->put(route('admin.users.email.update', $memberB->id), ['email' => 'b-new@example.test'])
            ->assertSessionHas('status');

        $this->assertSame('b-new@example.test', $memberB->fresh()->email);
    }

    public function test_deletion_request_and_soft_delete_retain_records(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::query()->firstOrFail();
        $member = User::factory()->active($package)->create(['registration_number' => 'PR12']);

        $this->actingAs($member)
            ->post(route('member.account.deletion'), ['confirm_deletion' => '1'])
            ->assertRedirect(route('login'));

        $this->assertSame(AccountStatus::PendingDeletion, $member->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.users.deletion.reject', $member->id))
            ->assertSessionHas('status');
        $this->assertSame(AccountStatus::Active, $member->fresh()->status);

        $member->refresh();
        $this->actingAs($member)
            ->post(route('member.account.deletion'), ['confirm_deletion' => '1'])
            ->assertRedirect(route('login'));
        $this->assertSame(AccountStatus::PendingDeletion, $member->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.users.deletion.approve', $member->id))
            ->assertSessionHas('status');

        $this->assertSame(AccountStatus::Inactive, $member->fresh()->status);
        $this->assertSame('deletion_approved', $member->fresh()->inactive_reason);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member->id))
            ->assertRedirect(route('admin.users.index'));

        $deleted = User::withTrashed()->findOrFail($member->id);
        $this->assertSame(AccountStatus::Deleted, $deleted->status);
        $this->assertTrue($deleted->trashed());
    }

    public function test_admin_can_create_active_member_with_mandatory_package(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $city = City::factory()->create();
        $caste = Caste::factory()->create();
        $package = Package::query()->where('slug', 'basic')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Admin Created User',
                'email' => 'created@example.test',
                'password' => 'Pass12345',
                'cnic' => '35202-1112223-4',
                'whatsapp_number' => '+923009998877',
                'gender' => 'male',
                'status' => 'active',
                'package_id' => $package->id,
                'father_name' => 'Father Name',
                'mother_name' => 'Mother Name',
                'date_of_birth' => '1994-03-10',
                'marital_status' => 'first_marriage',
                'sect' => 'Sunni',
                'caste_id' => $caste->id,
                'education' => 'MBA',
                'job_business' => 'Manager',
                'monthly_income_pkr' => 110000,
                'height' => "5'9\"",
                'complexion' => 'Fair',
                'city_id' => $city->id,
            ])->assertRedirect();

        $created = User::query()->where('email', 'created@example.test')->firstOrFail();
        $this->assertSame('PR1', $created->registration_number);
        $this->assertSame(AccountStatus::Active, $created->status);
        $this->assertSame($package->id, $created->current_package_id);
        Mail::assertSent(AccountApprovedMail::class);
    }
}
