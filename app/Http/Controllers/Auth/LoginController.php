<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $regNumber = strtoupper(trim((string) $request->validated('registration_number')));
        $password = (string) $request->validated('password');

        /** @var User|null $user */
        $user = User::withTrashed()
            ->where('role', UserRole::User)
            ->whereRaw('UPPER(registration_number) = ?', [$regNumber])
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            return back()
                ->withInput($request->only('registration_number'))
                ->withErrors(['registration_number' => 'Invalid registration number or password.']);
        }

        if ($user->trashed() || $user->status === AccountStatus::Deleted) {
            return back()->withErrors(['registration_number' => 'This account is no longer active. Please contact Admin.']);
        }

        if ($user->status === AccountStatus::PendingApproval) {
            return back()->withErrors(['registration_number' => 'Your registration is pending Admin approval. You will receive an email once approved.']);
        }

        if ($user->status === AccountStatus::Rejected) {
            return back()->withErrors(['registration_number' => 'Your registration was rejected. Please contact Admin for assistance.']);
        }

        if ($user->status === AccountStatus::PendingDeletion) {
            return back()->withErrors(['registration_number' => 'Your account has a pending deletion request and cannot log in.']);
        }

        if ($user->status === AccountStatus::Inactive) {
            return back()->withErrors(['registration_number' => 'Your account is currently inactive. Please contact Admin.']);
        }

        if ($user->status === AccountStatus::Active && ! $user->hasValidSubscription()) {
            $user->status = AccountStatus::Inactive;
            $user->inactive_reason = 'expired';
            $user->save();

            return back()->withErrors(['registration_number' => 'Your membership package has expired. Please contact Admin for renewal.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->status === AccountStatus::Suspended) {
            return redirect()->route('member.suspended');
        }

        return redirect()->intended(route('member.dashboard'));
    }

    public function showAdmin(): View
    {
        return view('auth.admin-login');
    }

    public function authenticateAdmin(AdminLoginRequest $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $password = (string) $request->validated('password');

        /** @var User|null $admin */
        $admin = User::query()
            ->where('role', UserRole::Admin)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($admin === null || $admin->status !== AccountStatus::Active || ! Hash::check($password, $admin->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid Admin credentials.']);
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $isAdmin = $request->user()?->isAdmin() === true;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isAdmin ? 'admin.login' : 'login');
    }
}
