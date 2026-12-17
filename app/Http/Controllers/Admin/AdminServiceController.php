<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::query()->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string', 'max:500'],
            'detailed_description' => ['required', 'string', 'max:10000'],
            'display_order' => ['required', 'integer', 'min:0', 'max:999999'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $imagePath = $mediaStorageService->storeServiceImage($request->file('image'));
        try {
            Service::query()->create([
                'name' => trim((string) $data['name']),
                'short_description' => trim((string) $data['short_description']),
                'detailed_description' => trim((string) $data['detailed_description']),
                'display_order' => (int) $data['display_order'],
                'image_path' => $imagePath,
            ]);
        } catch (\Throwable $exception) {
            $mediaStorageService->deleteStoredFile($imagePath);
            throw $exception;
        }

        return back()->with('status', 'Service added.');
    }

    public function update(Request $request, Service $service, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string', 'max:500'],
            'detailed_description' => ['required', 'string', 'max:10000'],
            'display_order' => ['required', 'integer', 'min:0', 'max:999999'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $oldImage = $service->image_path;
        $newImage = $request->hasFile('image')
            ? $mediaStorageService->storeServiceImage($request->file('image'))
            : $oldImage;

        $service->update([
            'name' => trim((string) $data['name']),
            'short_description' => trim((string) $data['short_description']),
            'detailed_description' => trim((string) $data['detailed_description']),
            'display_order' => (int) $data['display_order'],
            'image_path' => $newImage,
        ]);

        if ($newImage !== $oldImage) {
            $mediaStorageService->deleteStoredFile($oldImage);
        }

        return back()->with('status', 'Service updated.');
    }

    public function destroy(Service $service, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $oldImage = $service->image_path;
        $service->delete();
        $mediaStorageService->deleteStoredFile($oldImage);

        return back()->with('status', 'Service removed.');
    }
}
