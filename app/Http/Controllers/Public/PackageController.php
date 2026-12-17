<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::query()->orderBy('display_order')->get();
        $adminWhatsapp = SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number'));

        return view('public.packages', [
            'packages' => $packages,
            'adminWhatsapp' => $adminWhatsapp,
        ]);
    }

    public function image(Package $package): Response
    {
        $disk = config('matrimonial.profile_photo.disk', 'local');

        if (filled($package->image_path) && Storage::disk($disk)->exists($package->image_path)) {
            return response()->file(Storage::disk($disk)->path($package->image_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        $label = htmlspecialchars($package->name, ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 180"><rect width="320" height="180" fill="#881337"/><text x="160" y="96" fill="#fde68a" font-family="sans-serif" font-size="22" font-weight="bold" text-anchor="middle">'.$label.'</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
