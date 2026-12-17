<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = Review::query()->with(['reviewer', 'profileOwner']);

        if (filled($request->query('search'))) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($searchQuery) use ($term): void {
                $searchQuery->whereHas('reviewer', fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('registration_number', 'like', "%{$term}%"))
                    ->orWhereHas('profileOwner', fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('registration_number', 'like', "%{$term}%"));
            });
        }

        if (filled($request->query('status'))) {
            $query->where('status', (string) $request->query('status'));
        }

        return view('admin.reviews.index', [
            'reviews' => $query->latest('published_at')->paginate(20)->withQueryString(),
        ]);
    }

    public function remove(Request $request, Review $review, NotificationService $notificationService): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($review->status === Review::STATUS_REMOVED) {
            return back()->with('status', 'Review is already removed.');
        }

        $review->update([
            'status' => Review::STATUS_REMOVED,
            'removed_at' => now(),
            'removed_by' => $request->user()->id,
            'removal_reason' => filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null,
        ]);

        $body = 'An inappropriate review you submitted was removed by Admin.';
        if (filled($review->removal_reason)) {
            $body .= ' Reason: '.$review->removal_reason;
        }

        $notificationService->send(
            $review->reviewer,
            'review_admin_removed',
            'Review Removed by Admin',
            $body,
            Review::class,
            $review->id
        );

        return back()->with('status', 'Review removed and reviewer notified.');
    }
}
