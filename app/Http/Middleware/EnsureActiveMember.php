<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isMember()) {
            abort(403);
        }

        // Suspended users may view only a minimal suspended notice page; block all active member features.
        if ($user->status === AccountStatus::Suspended) {
            if ($request->routeIs('member.suspended', 'logout')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your account is suspended. Please contact Admin.'], 403);
            }

            return redirect()->route('member.suspended');
        }

        if (! $user->isActiveMember()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your account is not active or your package has expired.'], 403);
            }

            return redirect()->route('login')->withErrors([
                'registration_number' => 'Your account is not active or your package has expired. Please contact Admin.',
            ]);
        }

        return $next($request);
    }
}
