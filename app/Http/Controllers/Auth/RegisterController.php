<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Caste;
use App\Models\City;
use App\Services\AccountLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register', [
            'cities' => City::query()->active()->get(),
            'castes' => Caste::query()->active()->get(),
        ]);
    }

    public function store(RegisterRequest $request, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $user = $lifecycleService->registerMember(
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('register.confirmation')
            ->with('registered_number', $user->registration_number);
    }

    public function confirmation(): View
    {
        return view('auth.register-confirmation', [
            'registrationNumber' => session('registered_number'),
        ]);
    }
}
