<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProfileSearchService
{
    /**
     * Search eligible opposite-gender profiles sorted by newest profile_completed_at first.
     *
     * @param  array<string, mixed>  $filters
     */
    public function search(User $viewer, array $filters): LengthAwarePaginator
    {
        $todayPkt = Carbon::now('Asia/Karachi')->startOfDay();
        $todayStr = $todayPkt->toDateString();
        $oppositeGender = $viewer->gender?->opposite()?->value;

        $query = User::query()
            ->where('role', UserRole::User)
            ->where('status', AccountStatus::Active)
            ->whereNull('deleted_at')
            ->whereNotNull('profile_completed_at')
            ->whereDate('subscription_expires_on', '>', $todayStr)
            ->where('id', '!=', $viewer->id)
            ->when($oppositeGender !== null, fn (Builder $q) => $q->where('gender', $oppositeGender))
            ->when($oppositeGender === null, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->with(['profile.city', 'profile.caste']);

        $bands = collect(config('matrimonial.salary_bands', []))->keyBy('key');

        $query->whereHas('profile', function (Builder $profileQuery) use ($filters, $todayPkt, $bands): void {
            if (! empty($filters['city_id'])) {
                $profileQuery->where('city_id', (int) $filters['city_id']);
            }

            if (! empty($filters['caste_id'])) {
                $profileQuery->where('caste_id', (int) $filters['caste_id']);
            }

            if (! empty($filters['min_age'])) {
                $minAge = (int) $filters['min_age'];
                $maxDobForMinAge = $todayPkt->copy()->subYears($minAge)->toDateString();
                $profileQuery->whereDate('date_of_birth', '<=', $maxDobForMinAge);
            }

            if (! empty($filters['max_age'])) {
                $maxAge = (int) $filters['max_age'];
                $minDobExclusive = $todayPkt->copy()->subYears($maxAge + 1)->toDateString();
                $profileQuery->whereDate('date_of_birth', '>', $minDobExclusive);
            }

            if (! empty($filters['min_salary_band']) && $bands->has($filters['min_salary_band'])) {
                $minBand = $bands->get($filters['min_salary_band']);
                $profileQuery->where('monthly_income_pkr', '>=', (int) $minBand['min']);
            }

            if (! empty($filters['max_salary_band']) && $bands->has($filters['max_salary_band'])) {
                $maxBand = $bands->get($filters['max_salary_band']);
                $profileQuery->where('monthly_income_pkr', '<=', (int) $maxBand['max']);
            }
        });

        return $query
            ->orderByDesc('profile_completed_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }
}
