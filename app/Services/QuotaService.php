<?php

namespace App\Services;

use App\Models\DailyUsageCounter;
use App\Models\ProfileView;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotaService
{
    public function todayPktDate(): string
    {
        return Carbon::now('Asia/Karachi')->toDateString();
    }

    /**
     * @return array{
     *   views_used: int,
     *   views_limit: int,
     *   views_remaining: int,
     *   views_exhausted: bool,
     *   views_warning: bool,
     *   requests_used: int,
     *   requests_limit: int,
     *   requests_remaining: int,
     *   requests_exhausted: bool,
     *   requests_warning: bool,
     * }
     */
    public function getUsageSummary(User $user): array
    {
        $today = $this->todayPktDate();
        $cycle = (int) ($user->quota_cycle ?? 1);
        $package = $user->currentPackage;

        $counter = DailyUsageCounter::query()
            ->where('user_id', $user->id)
            ->whereDate('pkt_date', $today)
            ->where('quota_cycle', $cycle)
            ->first();

        $viewsUsed = (int) ($counter?->profile_views_used ?? 0);
        $requestsUsed = (int) ($counter?->requests_sent_used ?? 0);
        $viewsLimit = (int) ($package?->daily_profile_view_limit ?? 0);
        $requestsLimit = (int) ($package?->daily_request_limit ?? 0);

        $thresholdPercent = config('matrimonial.quota_warning_threshold_percent');

        $viewsWarning = is_numeric($thresholdPercent) && $viewsLimit > 0
            && (($viewsUsed / $viewsLimit) * 100) >= (float) $thresholdPercent
            && $viewsUsed < $viewsLimit;

        $requestsWarning = is_numeric($thresholdPercent) && $requestsLimit > 0
            && (($requestsUsed / $requestsLimit) * 100) >= (float) $thresholdPercent
            && $requestsUsed < $requestsLimit;

        return [
            'views_used' => $viewsUsed,
            'views_limit' => $viewsLimit,
            'views_remaining' => max(0, $viewsLimit - $viewsUsed),
            'views_exhausted' => $viewsUsed >= $viewsLimit,
            'views_warning' => $viewsWarning,
            'requests_used' => $requestsUsed,
            'requests_limit' => $requestsLimit,
            'requests_remaining' => max(0, $requestsLimit - $requestsUsed),
            'requests_exhausted' => $requestsUsed >= $requestsLimit,
            'requests_warning' => $requestsWarning,
        ];
    }

    public function hasViewedToday(User $viewer, User $target): bool
    {
        return ProfileView::query()
            ->where('viewer_id', $viewer->id)
            ->where('viewed_user_id', $target->id)
            ->whereDate('pkt_date', $this->todayPktDate())
            ->where('quota_cycle', (int) ($viewer->quota_cycle ?? 1))
            ->exists();
    }

    /**
     * Record a unique profile view in PKT day & quota cycle with row-level lock.
     * Returns false when the daily profile-view limit has been reached for a new profile.
     */
    public function recordProfileViewOrCheckLimit(User $viewer, User $target): bool
    {
        if ($viewer->id === $target->id || $viewer->isAdmin()) {
            return true;
        }

        $today = $this->todayPktDate();
        $cycle = (int) ($viewer->quota_cycle ?? 1);
        $limit = (int) ($viewer->currentPackage?->daily_profile_view_limit ?? 0);

        return DB::transaction(function () use ($viewer, $target, $today, $cycle, $limit): bool {
            $counter = $this->lockCounterRow($viewer->id, $today, $cycle);

            $alreadyViewed = ProfileView::query()
                ->where('viewer_id', $viewer->id)
                ->where('viewed_user_id', $target->id)
                ->whereDate('pkt_date', $today)
                ->where('quota_cycle', $cycle)
                ->exists();

            if ($alreadyViewed) {
                return true;
            }

            if ($counter->profile_views_used >= $limit) {
                return false;
            }

            ProfileView::query()->create([
                'viewer_id' => $viewer->id,
                'viewed_user_id' => $target->id,
                'pkt_date' => $today,
                'quota_cycle' => $cycle,
                'created_at' => now(),
            ]);

            $counter->increment('profile_views_used');

            return true;
        });
    }

    /**
     * Consume 1 daily request inside an active DB transaction.
     * Throws ValidationException when daily request limit is reached.
     */
    public function consumeRequestQuotaOrFail(User $sender): void
    {
        $today = $this->todayPktDate();
        $cycle = (int) ($sender->quota_cycle ?? 1);
        $limit = (int) ($sender->currentPackage?->daily_request_limit ?? 0);

        $counter = $this->lockCounterRow($sender->id, $today, $cycle);

        if ($counter->requests_sent_used >= $limit) {
            throw ValidationException::withMessages([
                'quota' => 'Your daily request limit has been reached. Your limit will reset at 12:00 AM PKT.',
            ]);
        }

        $counter->increment('requests_sent_used');
    }

    private function lockCounterRow(int $userId, string $todayPkt, int $cycle): DailyUsageCounter
    {
        DailyUsageCounter::query()->insertOrIgnore([
            'user_id' => $userId,
            'pkt_date' => $todayPkt,
            'quota_cycle' => $cycle,
            'profile_views_used' => 0,
            'requests_sent_used' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DailyUsageCounter::query()
            ->where('user_id', $userId)
            ->whereDate('pkt_date', $todayPkt)
            ->where('quota_cycle', $cycle)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
