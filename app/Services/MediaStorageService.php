<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaStorageService
{
    public function storeProfilePhoto(UploadedFile $file): string
    {
        $directory = config('matrimonial.profile_photo.directory', 'profile-photos');

        return $this->storeValidatedImage($file, $directory);
    }

    public function storePackageImage(UploadedFile $file): string
    {
        return $this->storeValidatedImage($file, 'package-images');
    }

    public function storeServiceImage(UploadedFile $file): string
    {
        return $this->storeValidatedImage($file, 'service-images');
    }

    public function storeSuccessStoryPhoto(UploadedFile $file): string
    {
        return $this->storeValidatedImage($file, 'success-story-photos');
    }

    public function deleteProfilePhoto(?string $path): void
    {
        $this->deleteStoredFile($path);
    }

    public function deleteStoredFile(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $disk = config('matrimonial.profile_photo.disk', 'local');

        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function storeValidatedImage(UploadedFile $file, string $directory): string
    {
        $allowedExtensions = config('matrimonial.profile_photo.allowed_extensions', ['jpg', 'jpeg', 'png']);
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('Only JPG, JPEG, and PNG images are allowed.');
        }

        $realPath = $file->getRealPath();
        $imageInfo = $realPath !== false ? @getimagesize($realPath) : false;

        if ($imageInfo === false || ! in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new InvalidArgumentException('Uploaded file is not a valid JPG or PNG image.');
        }

        $safeExtension = $imageInfo[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $filename = Str::uuid()->toString().'.'.$safeExtension;
        $disk = config('matrimonial.profile_photo.disk', 'local');

        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw new InvalidArgumentException('Unable to store uploaded image.');
        }

        return $storedPath;
    }
}
