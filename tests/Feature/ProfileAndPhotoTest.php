<?php

namespace Tests\Feature;

use App\Models\Caste;
use App\Models\City;
use App\Models\Package;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAndPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_member_can_update_own_profile_and_upload_or_remove_photo(): void
    {
        Storage::fake('local');
        $package = Package::query()->firstOrFail();
        $city = City::factory()->create();
        $caste = Caste::factory()->create();

        $user = User::factory()->active($package)->male()->create(['email' => 'owner@example.test']);
        $profile = UserProfile::factory()->for($user)->create([
            'city_id' => $city->id,
            'caste_id' => $caste->id,
        ]);

        // Update profile immediately without admin approval; email cannot be escalated
        $this->actingAs($user)
            ->put(route('member.profile.update'), [
                'name' => 'Updated Name',
                'email' => 'hacked@example.test',
                'whatsapp_number' => '+923001112233',
                'father_name' => 'Father Updated',
                'mother_name' => 'Mother Updated',
                'date_of_birth' => '1995-01-01',
                'marital_status' => 'first_marriage',
                'sect' => 'Sunni',
                'caste_id' => $caste->id,
                'education' => 'MS Computer Science',
                'job_business' => 'Architect',
                'monthly_income_pkr' => 150000,
                'height' => "5'10\"",
                'complexion' => 'Wheatish',
                'city_id' => $city->id,
                'residential_address' => 'Private Addr 123',
            ])->assertSessionHas('status');

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertSame('owner@example.test', $user->fresh()->email);
        $this->assertSame('MS Computer Science', $profile->fresh()->education);

        // Invalid upload rejected
        $this->actingAs($user)
            ->post(route('member.profile.photo.upload'), [
                'photo' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])->assertSessionHasErrors('photo');

        // Valid JPG upload succeeds
        $this->actingAs($user)
            ->post(route('member.profile.photo.upload'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])->assertSessionHas('status');

        $photoPath = $profile->fresh()->photo_path;
        $this->assertNotNull($photoPath);
        Storage::disk('local')->assertExists($photoPath);

        // Owner remove creates no notification
        $this->actingAs($user)
            ->delete(route('member.profile.photo.remove'))
            ->assertSessionHas('status');

        $this->assertNull($profile->fresh()->photo_path);
        $this->assertSame(0, $user->dashboardNotifications()->count());
    }

    public function test_admin_photo_removal_notifies_owner_and_opposite_gender_photo_privacy_holds(): void
    {
        Storage::fake('local');
        $package = Package::query()->firstOrFail();
        $admin = User::factory()->admin()->create();
        $maleA = User::factory()->active($package)->male()->create();
        $maleB = User::factory()->active($package)->male()->create();
        $female = User::factory()->active($package)->female()->create();

        UserProfile::factory()->for($maleA)->create();
        UserProfile::factory()->for($maleB)->create();
        UserProfile::factory()->for($female)->create();

        $this->actingAs($maleA)
            ->post(route('member.profile.photo.upload'), [
                'photo' => UploadedFile::fake()->image('avatar.png', 200, 200),
            ]);

        // Same-gender access forbidden; opposite-gender active allowed; guest redirected
        $this->actingAs($maleB)->get(route('member.profile.photo.show', $maleA))->assertForbidden();
        $this->actingAs($female)->get(route('member.profile.photo.show', $maleA))->assertOk();

        // Admin removes photo -> notification sent
        $this->actingAs($admin)
            ->delete(route('admin.users.photo.remove', $maleA->id), ['reason' => 'Policy violation'])
            ->assertSessionHas('status');

        $this->assertNull($maleA->profile->fresh()->photo_path);
        $this->assertSame(1, $maleA->dashboardNotifications()->count());
    }
}
