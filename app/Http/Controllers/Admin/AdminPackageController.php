<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePackageRequest;
use App\Models\Package;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminPackageController extends Controller
{
    public function index(): View
    {
        return view('admin.packages.index', [
            'packages' => Package::query()->orderBy('display_order')->get(),
        ]);
    }

    public function update(UpdatePackageRequest $request, Package $package, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $data = $request->validated();
        $features = collect(preg_split('/\r\n|\r|\n/', (string) ($data['features_text'] ?? '')))
            ->map(fn (string $feature): string => trim($feature))
            ->filter()
            ->values()
            ->all();

        $oldImagePath = $package->image_path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $mediaStorageService->storePackageImage($request->file('image'));
        }

        $package->update([
            'name' => trim((string) $data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'features' => $features,
            'price_pkr' => $data['price_pkr'],
            'daily_profile_view_limit' => $data['daily_profile_view_limit'],
            'daily_request_limit' => $data['daily_request_limit'],
            'image_path' => $newImagePath ?? $package->image_path,
        ]);

        if ($newImagePath !== null && $oldImagePath !== null) {
            $mediaStorageService->deleteStoredFile($oldImagePath);
        }

        return back()->with('status', "{$package->name} package updated. Limit changes apply immediately.");
    }
}
