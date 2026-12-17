<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()
            ->wishlists()
            ->with(['targetUser.profile.city', 'targetUser.profile.caste'])
            ->latest('created_at')
            ->get()
            ->filter(fn (Wishlist $item) => $item->targetUser !== null && $item->targetUser->isEligibleForDirectory());

        return view('member.wishlist', [
            'wishlistItems' => $items,
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $user);

        $owner = $request->user();
        if ($owner->id === $user->id) {
            abort(403);
        }

        Wishlist::query()->firstOrCreate(
            ['user_id' => $owner->id, 'target_user_id' => $user->id],
            ['created_at' => now()]
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => 'added', 'message' => 'Added to your Wishlist.']);
        }

        return back()->with('status', 'Profile added to your Wishlist.');
    }

    public function destroy(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $request->user()
            ->wishlists()
            ->where('target_user_id', $user->id)
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'removed', 'message' => 'Removed from your Wishlist.']);
        }

        return back()->with('status', 'Profile removed from your Wishlist.');
    }
}
