<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Models\ConnectionRequest;
use App\Models\Package;
use App\Models\QueryConversation;
use App\Models\Review;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChunkThreeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_public_fixed_pages_and_service_crud_are_available(): void
    {
        $this->get(route('contact'))->assertOk()->assertSee('Login to Submit a Query');
        $this->get(route('services.index'))->assertOk();
        $this->get(route('success-stories.index'))->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Profile Verification',
                'short_description' => 'Verified member support',
                'detailed_description' => 'Detailed assistance for profile verification.',
                'display_order' => 1,
            ])->assertSessionHasErrors('image');

        $service = Service::query()->create([
            'name' => 'Profile Matching',
            'short_description' => 'Assisted matching',
            'detailed_description' => 'Private assisted profile matching.',
            'display_order' => 2,
            'image_path' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => 'Updated Matching',
                'short_description' => 'Updated short text',
                'detailed_description' => 'Updated detailed text',
                'display_order' => 1,
            ])->assertSessionHas('status');

        $this->assertSame('Updated Matching', $service->fresh()->name);
        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $service))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_query_thread_requires_login_and_keeps_one_history(): void
    {
        $this->post(route('member.queries.reply'), ['body' => 'Unauthenticated query'])
            ->assertRedirect(route('login'));

        $package = Package::query()->firstOrFail();
        $member = User::factory()->active($package)->create();

        $this->actingAs($member)
            ->post(route('member.queries.reply'), ['body' => 'Please help with my profile.'])
            ->assertSessionHas('status');

        $conversation = QueryConversation::query()->where('user_id', $member->id)->firstOrFail();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.queries.reply', $conversation), ['body' => 'Admin reply in the same thread.'])
            ->assertSessionHas('status');

        $this->assertDatabaseCount('query_conversations', 1);
        $this->assertDatabaseCount('query_messages', 2);
    }

    public function test_review_requires_history_edit_delete_and_no_resubmit(): void
    {
        $package = Package::query()->firstOrFail();
        $reviewer = User::factory()->active($package)->male()->create();
        $owner = User::factory()->active($package)->female()->create();
        UserProfile::factory()->for($reviewer)->create();
        UserProfile::factory()->for($owner)->create();

        $this->actingAs($reviewer)
            ->post(route('member.reviews.store', $owner), [
                'rating' => 5,
                'comment' => 'Excellent match.',
            ])
            ->assertSessionHasErrors('review');

        $connection = ConnectionRequest::query()->create([
            'sender_id' => $reviewer->id,
            'recipient_id' => $owner->id,
            'status' => ConnectionStatus::Accepted,
        ]);

        $this->actingAs($reviewer)
            ->post(route('member.reviews.store', $owner), [
                'rating' => 5,
                'comment' => 'Excellent match.',
            ])
            ->assertSessionHas('status');

        $review = Review::query()->where('reviewer_id', $reviewer->id)->firstOrFail();
        $this->actingAs($reviewer)
            ->put(route('member.reviews.update', $review), [
                'rating' => 4,
                'comment' => 'Updated review.',
            ])
            ->assertSessionHas('status');

        $this->actingAs($reviewer)
            ->delete(route('member.reviews.destroy', $review))
            ->assertSessionHas('status');

        $this->assertSame(Review::STATUS_DELETED, $review->fresh()->status);
        $this->actingAs($reviewer)
            ->post(route('member.reviews.store', $owner), [
                'rating' => 3,
            ])
            ->assertSessionHasErrors('review');

        $connection->update([
            'status' => ConnectionStatus::AdminRemoved,
            'admin_removed_at' => now(),
        ]);
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'status' => Review::STATUS_DELETED,
        ]);
    }

    public function test_admin_review_removal_notifies_reviewer_and_blocks_resubmission(): void
    {
        $package = Package::query()->firstOrFail();
        $reviewer = User::factory()->active($package)->male()->create();
        $owner = User::factory()->active($package)->female()->create();

        $review = Review::query()->create([
            'reviewer_id' => $reviewer->id,
            'profile_owner_id' => $owner->id,
            'rating' => 2,
            'comment' => 'Test review',
            'status' => Review::STATUS_ACTIVE,
            'published_at' => now(),
        ]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.reviews.remove', $review), ['reason' => 'Inappropriate'])
            ->assertSessionHas('status');

        $this->assertSame(Review::STATUS_REMOVED, $review->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $reviewer->id,
            'type' => 'review_admin_removed',
        ]);

        $this->actingAs($reviewer)
            ->post(route('member.reviews.store', $owner), ['rating' => 5])
            ->assertSessionHasErrors('review');
    }

    public function test_success_story_pending_consent_publish_reject_and_permanent_delete(): void
    {
        $package = Package::query()->firstOrFail();
        $member = User::factory()->active($package)->create();

        $this->actingAs($member)
            ->post(route('member.success-stories.store'), [
                'title' => 'Our Story',
                'description' => 'We found each other through the platform.',
                'couple_names' => 'A and B',
            ])
            ->assertSessionHas('status');

        $story = SuccessStory::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertSame(SuccessStory::STATUS_PENDING, $story->status);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.success-stories.publish', $story), [])
            ->assertSessionHasErrors('consent_confirmed');

        $this->actingAs($admin)
            ->post(route('admin.success-stories.publish', $story), ['consent_confirmed' => '1'])
            ->assertSessionHas('status');
        $this->assertSame(SuccessStory::STATUS_PUBLISHED, $story->fresh()->status);

        $this->actingAs($member)
            ->put(route('member.success-stories.update', $story), [
                'title' => 'Unauthorized edit',
                'description' => 'Cannot edit after publication.',
                'couple_names' => 'A and B',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.success-stories.destroy', $story), [
                'confirm_permanent_delete' => '1',
            ])
            ->assertRedirect(route('admin.success-stories.index'));
        $this->assertDatabaseMissing('success_stories', ['id' => $story->id]);

        $rejected = SuccessStory::query()->create([
            'user_id' => $member->id,
            'title' => 'Rejected Story',
            'description' => 'Not suitable',
            'couple_names' => 'C and D',
            'status' => SuccessStory::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.success-stories.reject', $rejected), ['reason' => 'Consent not verified'])
            ->assertSessionHas('status');
        $this->assertSame(SuccessStory::STATUS_REJECTED, $rejected->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->id,
            'type' => 'success_story_rejected',
        ]);
    }
}
