<?php

namespace App\Providers;

use App\Models\ConnectionRequest;
use App\Models\Notification;
use App\Models\QueryConversation;
use App\Models\Review;
use App\Models\SuccessStory;
use App\Models\User;
use App\Policies\ConnectionRequestPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\ProfilePolicy;
use App\Policies\QueryConversationPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\SuccessStoryPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(User::class, ProfilePolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(ConnectionRequest::class, ConnectionRequestPolicy::class);
        Gate::policy(QueryConversation::class, QueryConversationPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(SuccessStory::class, SuccessStoryPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip().'|'.strtolower((string) $request->input('registration_number', $request->input('email', ''))));
        });

        RateLimiter::for('registration', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip().'|'.strtolower((string) $request->input('email', '')));
        });

        RateLimiter::for('query', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip().'|'.(string) $request->user()?->id);
        });
    }
}
