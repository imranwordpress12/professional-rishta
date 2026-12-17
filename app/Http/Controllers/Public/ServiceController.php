<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('public.services', [
            'services' => Service::query()->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    public function image(Service $service): Response
    {
        $disk = config('matrimonial.profile_photo.disk', 'local');

        if (filled($service->image_path) && Storage::disk($disk)->exists($service->image_path)) {
            return response()->file(Storage::disk($disk)->path($service->image_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return response('', 404);
    }
}
