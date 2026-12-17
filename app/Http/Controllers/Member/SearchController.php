<?php

namespace App\Http\Controllers\Member;

use App\Enums\ConnectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\SearchRequest;
use App\Models\Caste;
use App\Models\City;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ConnectionService;
use App\Services\ProfileSearchService;
use App\Services\QuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(
        SearchRequest $request,
        ProfileSearchService $searchService,
        QuotaService $quotaService
    ): View {
        $viewer = $request->user();
        $filters = $request->validated();

        $profiles = $searchService->search($viewer, $filters);
        $wishlistIds = $viewer->wishlists()->pluck('target_user_id')->all();

        return view('member.search', [
            'profiles' => $profiles,
            'filters' => $filters,
            'cities' => City::query()->active()->get(),
            'castes' => Caste::query()->active()->get(),
            'salaryBands' => config('matrimonial.salary_bands', []),
            'wishlistIds' => $wishlistIds,
            'usage' => $quotaService->getUsageSummary($viewer),
            'adminWhatsapp' => SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number')),
            'adminEmail' => SiteSetting::getValue('admin_contact_email', config('matrimonial.contact.email')),
        ]);
    }

    public function show(
        Request $request,
        User $user,
        QuotaService $quotaService,
        ConnectionService $connectionService
    ): View {
        Gate::authorize('view', $user);

        $viewer = $request->user();
        $adminWhatsapp = SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number'));
        $adminEmail = SiteSetting::getValue('admin_contact_email', config('matrimonial.contact.email'));

        $allowed = $quotaService->recordProfileViewOrCheckLimit($viewer, $user);

        if (! $allowed) {
            return view('member.profile-limit-reached', [
                'usage' => $quotaService->getUsageSummary($viewer),
                'adminWhatsapp' => $adminWhatsapp,
                'adminEmail' => $adminEmail,
            ]);
        }

        $user->load(['profile.city', 'profile.caste']);
        $connection = $connectionService->findBetween($viewer, $user);
        $canViewWhatsApp = $connectionService->canViewWhatsApp($viewer, $user);
        $isWishlisted = $viewer->wishlists()->where('target_user_id', $user->id)->exists();
        $activeReviews = Review::query()
            ->where('profile_owner_id', $user->id)
            ->where('status', Review::STATUS_ACTIVE)
            ->with('reviewer')
            ->latest('published_at')
            ->get();
        $ownReview = Review::query()
            ->where('reviewer_id', $viewer->id)
            ->where('profile_owner_id', $user->id)
            ->first();

        return view('member.profile-show', [
            'member' => $user,
            'profile' => $user->profile,
            'connection' => $connection,
            'canViewWhatsApp' => $canViewWhatsApp,
            'isWishlisted' => $isWishlisted,
            'usage' => $quotaService->getUsageSummary($viewer),
            'adminWhatsapp' => $adminWhatsapp,
            'adminEmail' => $adminEmail,
            'activeReviews' => $activeReviews,
            'ownReview' => $ownReview,
            'reviewEligible' => $connection !== null
                && in_array($connection->status, [
                    ConnectionStatus::Accepted,
                    ConnectionStatus::AdminRemoved,
                ], true),
        ]);
    }
}
