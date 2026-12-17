<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\ChangePasswordRequest;
use App\Http\Requests\Member\UpdateProfileRequest;
use App\Http\Requests\Member\UploadPhotoRequest;
use App\Models\Caste;
use App\Models\City;
use App\Models\User;
use App\Services\AccountLifecycleService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('profile');

        return view('member.profile-edit', [
            'user' => $user,
            'profile' => $user->profile,
            'cities' => City::query()->active()->get(),
            'castes' => Caste::query()->active()->get(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => trim((string) $data['name']),
            'whatsapp_number' => trim((string) $data['whatsapp_number']),
        ]);

        $profile = $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'father_name' => trim((string) $data['father_name']),
                'mother_name' => trim((string) $data['mother_name']),
                'date_of_birth' => $data['date_of_birth'],
                'marital_status' => $data['marital_status'],
                'sect' => trim((string) $data['sect']),
                'caste_id' => (int) $data['caste_id'],
                'education' => trim((string) $data['education']),
                'job_business' => trim((string) $data['job_business']),
                'monthly_income_pkr' => (int) $data['monthly_income_pkr'],
                'height' => trim((string) $data['height']),
                'complexion' => trim((string) $data['complexion']),
                'city_id' => (int) $data['city_id'],
                'residential_address' => isset($data['residential_address']) ? trim((string) $data['residential_address']) : null,
                'father_profession' => $data['father_profession'] ?? null,
                'mother_profession' => $data['mother_profession'] ?? null,
                'total_siblings' => $data['total_siblings'] ?? null,
                'brothers_count' => $data['brothers_count'] ?? null,
                'sisters_count' => $data['sisters_count'] ?? null,
                'sibling_position' => $data['sibling_position'] ?? null,
                'family_details' => $data['family_details'] ?? null,
                'partner_preferred_age' => $data['partner_preferred_age'] ?? null,
                'partner_preferred_education' => $data['partner_preferred_education'] ?? null,
                'partner_preferred_location' => $data['partner_preferred_location'] ?? null,
                'partner_caste_preference' => $data['partner_caste_preference'] ?? null,
                'partner_sect_preference' => $data['partner_sect_preference'] ?? null,
                'partner_preferred_height' => $data['partner_preferred_height'] ?? null,
                'partner_marital_status' => $data['partner_marital_status'] ?? null,
                'partner_job_preference' => $data['partner_job_preference'] ?? null,
                'partner_family_preference' => $data['partner_family_preference'] ?? null,
                'partner_other_preferences' => $data['partner_other_preferences'] ?? null,
            ]
        );

        if ($user->profile_completed_at === null && $profile->hasMandatoryFieldsComplete()) {
            $user->profile_completed_at = now();
            $user->save();
        }

        return back()->with('status', 'Your profile changes have been saved.');
    }

    public function uploadPhoto(UploadPhotoRequest $request, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $user = $request->user()->load('profile');
        $profile = $user->profile;
        if ($profile === null) {
            return back()->withErrors(['photo' => 'Profile record not found.']);
        }

        $oldPath = $profile->photo_path;
        $newPath = $mediaStorageService->storeProfilePhoto($request->file('photo'));

        $profile->update(['photo_path' => $newPath]);
        $mediaStorageService->deleteProfilePhoto($oldPath);

        return back()->with('status', 'Profile picture updated.');
    }

    public function removePhoto(Request $request, MediaStorageService $mediaStorageService): RedirectResponse
    {
        $profile = $request->user()->profile;
        if ($profile !== null && filled($profile->photo_path)) {
            $oldPath = $profile->photo_path;
            $profile->update(['photo_path' => null]);
            $mediaStorageService->deleteProfilePhoto($oldPath);
        }

        return back()->with('status', 'Profile picture removed.');
    }

    public function servePhoto(User $user): Response
    {
        Gate::authorize('view', $user);

        $photoPath = $user->profile?->photo_path;
        $disk = config('matrimonial.profile_photo.disk', 'local');

        if (filled($photoPath) && Storage::disk($disk)->exists($photoPath)) {
            return response()->file(Storage::disk($disk)->path($photoPath), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160"><rect width="160" height="160" fill="#e2e8f0"/><circle cx="80" cy="60" r="30" fill="#94a3b8"/><path d="M30 145c0-28 22-45 50-45s50 17 50 45" fill="#94a3b8"/></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function showChangePassword(): View
    {
        return view('member.change-password');
    }

    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = Hash::make((string) $request->validated('password'));
        $user->setRememberToken(null);
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($user->isAdmin() ? 'admin.login' : 'login')
            ->with('status', 'Your password has been updated. Please log in again.');
    }

    public function requestDeletion(Request $request, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $request->validate([
            'confirm_deletion' => ['accepted'],
        ]);

        $user = $request->user();
        $lifecycleService->requestDeletion($user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Your account deletion request has been submitted for Admin review.');
    }
}
