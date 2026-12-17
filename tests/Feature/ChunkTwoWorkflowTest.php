<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ConnectionStatus;
use App\Models\Caste;
use App\Models\City;
use App\Models\ConnectionRequest;
use App\Models\Package;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\ConnectionService;
use App\Services\QuotaService;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChunkTwoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_public_package_page_keeps_fixed_order_and_four_packages(): void
    {
        $this->get(route('packages.index'))
            ->assertOk()
            ->assertSeeInOrder(['Basic', 'Royal', 'Premium', 'Personalized']);

        $this->assertSame(
            ['basic', 'royal', 'premium', 'personalized'],
            Package::query()->orderBy('display_order')->pluck('slug')->all()
        );
    }

    public function test_search_returns_only_opposite_gender_active_profiles_with_filters(): void
    {
        $package = Package::query()->firstOrFail();
        $package->update(['daily_profile_view_limit' => 20, 'daily_request_limit' => 20]);

        $city = City::factory()->create(['name' => 'Lahore Test']);
        $caste = Caste::factory()->create(['name' => 'Test Caste']);
        $maleViewer = User::factory()->active($package)->male()->create();
        UserProfile::factory()->for($maleViewer)->create(['city_id' => $city->id, 'caste_id' => $caste->id]);

        $femaleMatch = User::factory()->active($package)->female()->create();
        UserProfile::factory()->for($femaleMatch)->create([
            'city_id' => $city->id,
            'caste_id' => $caste->id,
            'date_of_birth' => '1998-06-15',
            'monthly_income_pkr' => 65000,
        ]);

        $sameGender = User::factory()->active($package)->male()->create();
        UserProfile::factory()->for($sameGender)->create(['city_id' => $city->id, 'caste_id' => $caste->id]);

        $this->actingAs($maleViewer)
            ->get(route('member.search', [
                'city_id' => $city->id,
                'caste_id' => $caste->id,
                'min_age' => 25,
                'max_age' => 30,
                'min_salary_band' => '60000_70000',
                'max_salary_band' => '70000_80000',
            ]))
            ->assertOk()
            ->assertSee($femaleMatch->name)
            ->assertDontSee($sameGender->name)
            ->assertDontSee('Private Street');
    }

    public function test_unique_profile_view_revisits_are_free_and_next_request_prevention_holds(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Karachi'));

        $package = Package::query()->firstOrFail();
        $package->update(['daily_profile_view_limit' => 2, 'daily_request_limit' => 2]);
        $viewer = User::factory()->active($package)->male()->create();
        UserProfile::factory()->for($viewer)->create();

        $target = User::factory()->active($package)->female()->create();
        UserProfile::factory()->for($target)->create();

        $quotaService = app(QuotaService::class);
        $this->assertTrue($quotaService->recordProfileViewOrCheckLimit($viewer, $target));
        $this->assertTrue($quotaService->recordProfileViewOrCheckLimit($viewer, $target));

        $this->assertDatabaseCount('profile_views', 1);
        $summary = $quotaService->getUsageSummary($viewer);
        $this->assertSame(1, $summary['views_used']);

        $connectionService = app(ConnectionService::class);
        $connection = $connectionService->sendRequest($viewer, $target);
        $this->assertSame(ConnectionStatus::Pending, $connection->status);

        $this->expectException(ValidationException::class);
        $connectionService->sendRequest($viewer, $target);
    }

    public function test_accept_cancel_admin_remove_and_package_change_behaviors(): void
    {
        $package = Package::query()->firstOrFail();
        $package->update(['daily_profile_view_limit' => 5, 'daily_request_limit' => 5]);
        $sender = User::factory()->active($package)->male()->create();
        $recipient = User::factory()->active($package)->female()->create();
        UserProfile::factory()->for($sender)->create();
        UserProfile::factory()->for($recipient)->create();

        $connection = ConnectionRequest::query()->create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'status' => ConnectionStatus::Pending,
        ]);

        $connectionService = app(ConnectionService::class);
        $connectionService->acceptRequest($recipient, $connection);
        $this->assertTrue($connectionService->canViewWhatsApp($sender, $recipient));

        $recipient->status = AccountStatus::Suspended;
        $recipient->save();
        $this->assertFalse($connectionService->canViewWhatsApp($sender, $recipient->fresh()));

        $recipient->status = AccountStatus::Active;
        $recipient->save();
        $this->assertTrue($connectionService->canViewWhatsApp($sender, $recipient->fresh()));

        $admin = User::factory()->admin()->create();
        $connectionService->adminRemoveConnection($admin, $connection->fresh());
        $this->assertSame(ConnectionStatus::AdminRemoved, $connection->fresh()->status);
        $this->assertFalse($connectionService->canViewWhatsApp($sender, $recipient->fresh()));

        $newPackage = Package::query()->where('slug', 'premium')->firstOrFail();
        $newPackage->update(['daily_profile_view_limit' => 10, 'daily_request_limit' => 10]);
        app(SubscriptionService::class)->changePackage($admin, $sender, $newPackage);

        $sender->refresh();
        $this->assertSame($newPackage->id, $sender->current_package_id);
        $this->assertGreaterThan(1, $sender->quota_cycle);
        $this->assertSame(0, app(QuotaService::class)->getUsageSummary($sender)['views_used']);
        $this->assertSame(0, app(QuotaService::class)->getUsageSummary($sender)['requests_used']);

        Carbon::setTestNow();
    }
}
