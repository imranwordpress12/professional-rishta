<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SuccessStoryController extends Controller
{
    public function index(Request $request): View
    {
        $story = SuccessStory::query()->where('user_id', $request->user()->id)->latest()->first();

        return view('member.success-stories', [
            'story' => $story,
        ]);
    }

    public function store(Request $request, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $existing = SuccessStory::query()->where('user_id', $request->user()->id)->latest()->first();
        if ($existing !== null && in_array($existing->status, [
            SuccessStory::STATUS_PENDING,
            SuccessStory::STATUS_PUBLISHED,
            SuccessStory::STATUS_REJECTED,
        ], true)) {
            throw ValidationException::withMessages([
                'story' => 'You already have a Success Story record that is pending, published or permanently rejected.',
            ]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:10000'],
            'couple_names' => ['required', 'string', 'max:200'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $mediaStorageService->storeSuccessStoryPhoto($request->file('photo'))
            : null;

        try {
            SuccessStory::query()->create([
                'user_id' => $request->user()->id,
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'couple_names' => trim((string) $data['couple_names']),
                'photo_path' => $photoPath,
                'status' => SuccessStory::STATUS_PENDING,
            ]);
        } catch (\Throwable $exception) {
            if ($photoPath !== null) {
                $mediaStorageService->deleteStoredFile($photoPath);
            }
            throw $exception;
        }

        return back()->with('status', 'Success Story submitted for Admin approval.');
    }

    public function update(Request $request, SuccessStory $story, MediaStorageService $mediaStorageService): RedirectResponse
    {
        Gate::authorize('update', $story);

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

        return back()->with('status', 'Pending Success Story updated.');
    }
}
