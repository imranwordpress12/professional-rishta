<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use App\Services\MediaStorageService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSuccessStoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = SuccessStory::query()->with('user');
        if (filled($request->query('status'))) {
            $query->where('status', (string) $request->query('status'));
        }

        return view('admin.success-stories.index', [
            'stories' => $query->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function publish(Request $request, SuccessStory $story, NotificationService $notificationService): RedirectResponse
    {
        $data = $request->validate([
            'consent_confirmed' => ['accepted'],
        ]);

        if ($story->status !== SuccessStory::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'consent_confirmed' => 'Only pending Success Stories can be published.',
            ]);
        }

        $story->update([
            'status' => SuccessStory::STATUS_PUBLISHED,
            'consent_confirmed_at' => now(),
            'consent_confirmed_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        return back()->with('status', 'Success Story published with consent confirmation.');
    }

    public function update(Request $request, SuccessStory $story, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:10000'],
            'couple_names' => ['required', 'string', 'max:200'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $oldPhoto = $story->photo_path;
        $newPhoto = $request->hasFile('photo')
            ? $mediaStorageService->storeSuccessStoryPhoto($request->file('photo'))
            : $oldPhoto;

        $story->update([
            'title' => trim((string) $data['title']),
            'description' => trim((string) $data['description']),
            'couple_names' => trim((string) $data['couple_names']),
            'photo_path' => $newPhoto,
        ]);

        if ($newPhoto !== $oldPhoto) {
            $mediaStorageService->deleteStoredFile($oldPhoto);
        }

        return back()->with('status', 'Success Story updated by Admin.');
    }

    public function reject(Request $request, SuccessStory $story, NotificationService $notificationService): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($story->status !== SuccessStory::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'story' => 'Only pending Success Stories can be rejected.',
            ]);
        }

        DB::transaction(function () use ($request, $story, $data, $notificationService): void {
            $story->update([
                'status' => SuccessStory::STATUS_REJECTED,
                'rejected_at' => now(),
                'rejected_by' => $request->user()->id,
                'rejection_reason' => filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null,
            ]);

            $body = 'Your Success Story submission was rejected by Admin.';
            if (filled($story->rejection_reason)) {
                $body .= ' Reason: '.$story->rejection_reason;
            }

            $notificationService->send(
                $story->user,
                'success_story_rejected',
                'Success Story Rejected',
                $body,
                SuccessStory::class,
                $story->id
            );
        });

        return back()->with('status', 'Success Story rejected permanently and submitter notified.');
    }

    public function destroy(Request $request, SuccessStory $story, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $confirmed = $request->validate([
            'confirm_permanent_delete' => ['accepted'],
        ]);

        if ($story->status !== SuccessStory::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'story' => 'Only published Success Stories can be permanently deleted.',
            ]);
        }

        $photoPath = $story->photo_path;
        DB::transaction(function () use ($story): void {
            $story->delete();
        });
        $mediaStorageService->deleteStoredFile($photoPath);

        return redirect()->route('admin.success-stories.index')
            ->with('status', 'Success Story and its media were permanently deleted.');
    }
}
