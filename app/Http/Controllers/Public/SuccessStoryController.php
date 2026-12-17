<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SuccessStoryController extends Controller
{
    public function index(): View
    {
        return view('public.success-stories', [
            'stories' => SuccessStory::query()
                ->where('status', SuccessStory::STATUS_PUBLISHED)
                ->latest('published_at')
                ->get(),
        ]);
    }

    public function photo(SuccessStory $story): Response
    {
        abort_unless($story->status === SuccessStory::STATUS_PUBLISHED, 404);

        $disk = config('matrimonial.profile_photo.disk', 'local');
        if (filled($story->photo_path) && Storage::disk($disk)->exists($story->photo_path)) {
            return response()->file(Storage::disk($disk)->path($story->photo_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return response('', 404);
    }
}
