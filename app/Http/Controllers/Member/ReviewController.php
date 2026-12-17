<?php

namespace App\Http\Controllers\Member;

use App\Enums\ConnectionStatus;
use App\Http\Controllers\Controller;
use App\Models\ConnectionRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:3000'],
        ]);

        $reviewer = $request->user();
        if ($reviewer->id === $user->id) {
            abort(403);
        }

        $existing = Review::query()
            ->where('reviewer_id', $reviewer->id)
            ->where('profile_owner_id', $user->id)
            ->first();
        if ($existing !== null) {
            throw ValidationException::withMessages([
                'review' => 'You have already submitted a review for this profile.',
            ]);
        }

        $eligible = ConnectionRequest::query()
            ->where(function ($query) use ($reviewer, $user): void {
                $query->where(function ($pair) use ($reviewer, $user): void {
                    $pair->where('sender_id', $reviewer->id)->where('recipient_id', $user->id);
                })->orWhere(function ($pair) use ($reviewer, $user): void {
                    $pair->where('sender_id', $user->id)->where('recipient_id', $reviewer->id);
                });
            })
            ->whereIn('status', [ConnectionStatus::Accepted, ConnectionStatus::AdminRemoved])
            ->exists();

        if (! $eligible) {
            throw ValidationException::withMessages([
                'review' => 'An accepted connection is required to review this member.',
            ]);
        }

        Review::query()->create([
            'reviewer_id' => $reviewer->id,
            'profile_owner_id' => $user->id,
            'rating' => $data['rating'],
            'comment' => filled($data['comment'] ?? null) ? trim((string) $data['comment']) : null,
            'status' => Review::STATUS_ACTIVE,
            'published_at' => now(),
        ]);

        return back()->with('status', 'Review published.');
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        Gate::authorize('update', $review);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:3000'],
        ]);

        $review->update([
            'rating' => $data['rating'],
            'comment' => filled($data['comment'] ?? null) ? trim((string) $data['comment']) : null,
            'published_at' => now(),
        ]);

        return back()->with('status', 'Review updated.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);
        $review->update([
            'status' => Review::STATUS_DELETED,
            'deleted_at' => now(),
        ]);

        return back()->with('status', 'Review deleted permanently and cannot be submitted again.');
    }
}
