<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\PackageActionType;
use App\Enums\UserRole;
use App\Mail\PackageExpiredNoticeMail;
use App\Mail\PackageExpiryReminderMail;
use App\Mail\PackageReactivatedMail;
use App\Models\Package;
use App\Models\PackageAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private readonly EmailDispatchService $emailDispatchService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function calculateExpiryDate(Carbon $startsOnPkt): Carbon
    {
        return $startsOnPkt->copy()->setTimezone('Asia/Karachi')->startOfDay()->addMonthNoOverflow();
    }

    /**
     * Change an active (or eligible) member's package immediately.
     * Starts a new calendar-month cycle and resets daily view & request usage to zero.
     */
    public function changePackage(User $admin, User $member, Package $package, ?string $notes = null): User
    {
        if ($member->trashed() || $member->status === AccountStatus::Deleted) {
            throw ValidationException::withMessages(['user' => 'Cannot assign a package to a deleted user.']);
        }

        if ($member->status !== AccountStatus::Active) {
            throw ValidationException::withMessages(['status' => 'Package change while active requires an Active account. Use Reactivate for Inactive accounts.']);
        }

        DB::transaction(function () use ($admin, $member, $package, $notes): void {
            $startsOn = Carbon::now('Asia/Karachi')->startOfDay();
            $expiresOn = $this->calculateExpiryDate($startsOn);

            $member->current_package_id = $package->id;
            $member->subscription_starts_on = $startsOn;
            $member->subscription_expires_on = $expiresOn;
            $member->expiry_reminder_3d_sent_for = null;
            $member->expiry_notice_sent_for = null;
            $member->quota_cycle = ($member->quota_cycle ?? 1) + 1;
            $member->save();

            PackageAssignment::query()->create([
                'user_id' => $member->id,
                'package_id' => $package->id,
                'assigned_by_admin_id' => $admin->id,
                'action_type' => PackageActionType::PackageChange,
                'price_pkr_snapshot' => $package->price_pkr,
                'starts_on' => $startsOn->toDateString(),
                'expires_on' => $expiresOn->toDateString(),
                'notes' => $notes,
            ]);

            $this->auditLogService->record(
                $admin,
                'ADMIN_CHANGED_PACKAGE',
                User::class,
                $member->id,
                "Changed package for {$member->registration_number} to {$package->name}; new expiry {$expiresOn->toDateString()}."
            );
        });

        return $member->refresh();
    }

    /**
     * Renew/reactivate an expired or inactive member (defaults to current package if none passed).
     */
    public function renewAndReactivate(User $admin, User $member, ?Package $package = null, ?string $notes = null): User
    {
        $targetPackage = $package ?? $member->currentPackage;
        if ($targetPackage === null) {
            throw ValidationException::withMessages([
                'package_id' => 'A package must be assigned to reactivate this account.',
            ]);
        }

        DB::transaction(function () use ($admin, $member, $targetPackage, $notes): void {
            $startsOn = Carbon::now('Asia/Karachi')->startOfDay();
            $expiresOn = $this->calculateExpiryDate($startsOn);

            $member->status = AccountStatus::Active;
            $member->inactive_reason = null;
            $member->suspension_reason = null;
            $member->current_package_id = $targetPackage->id;
            $member->subscription_starts_on = $startsOn;
            $member->subscription_expires_on = $expiresOn;
            $member->expiry_reminder_3d_sent_for = null;
            $member->expiry_notice_sent_for = null;
            $member->quota_cycle = ($member->quota_cycle ?? 1) + 1;
            $member->save();

            PackageAssignment::query()->create([
                'user_id' => $member->id,
                'package_id' => $targetPackage->id,
                'assigned_by_admin_id' => $admin->id,
                'action_type' => PackageActionType::Renewal,
                'price_pkr_snapshot' => $targetPackage->price_pkr,
                'starts_on' => $startsOn->toDateString(),
                'expires_on' => $expiresOn->toDateString(),
                'notes' => $notes,
            ]);

            $this->auditLogService->record(
                $admin,
                'ADMIN_RENEWED_SUBSCRIPTION',
                User::class,
                $member->id,
                "Reactivated {$member->registration_number} on {$targetPackage->name}; new expiry {$expiresOn->toDateString()}."
            );
        });

        $member->refresh();
        $this->emailDispatchService->send($member, $member->email, new PackageReactivatedMail($member, $targetPackage));

        return $member;
    }

    /**
     * Process daily expiries and 3-day reminders in Asia/Karachi timezone.
     *
     * @return array{expired_count: int, reminder_count: int}
     */
    public function processExpiriesAndReminders(): array
    {
        $todayPkt = Carbon::now('Asia/Karachi')->startOfDay();
        $todayStr = $todayPkt->toDateString();
        $reminderTargetStr = $todayPkt->copy()->addDays(3)->toDateString();

        $expiredCount = 0;
        $reminderCount = 0;

        $expiringUsers = User::query()
            ->where('role', UserRole::User)
            ->where('status', AccountStatus::Active)
            ->whereNotNull('subscription_expires_on')
            ->whereDate('subscription_expires_on', '<=', $todayStr)
            ->get();

        foreach ($expiringUsers as $user) {
            $expiryDateStr = $user->subscription_expires_on?->toDateString();
            $shouldNotify = $expiryDateStr !== null && $user->expiry_notice_sent_for?->toDateString() !== $expiryDateStr;

            $user->status = AccountStatus::Inactive;
            $user->inactive_reason = 'expired';
            if ($shouldNotify) {
                $user->expiry_notice_sent_for = $expiryDateStr;
            }
            $user->save();

            if ($shouldNotify) {
                $this->emailDispatchService->send($user, $user->email, new PackageExpiredNoticeMail($user));
            }

            $expiredCount++;
        }

        $reminderUsers = User::query()
            ->where('role', UserRole::User)
            ->where('status', AccountStatus::Active)
            ->whereDate('subscription_expires_on', '=', $reminderTargetStr)
            ->get();

        foreach ($reminderUsers as $user) {
            $expiryDateStr = $user->subscription_expires_on?->toDateString();
            if ($expiryDateStr !== null && $user->expiry_reminder_3d_sent_for?->toDateString() === $expiryDateStr) {
                continue;
            }

            $user->expiry_reminder_3d_sent_for = $expiryDateStr;
            $user->save();

            $this->emailDispatchService->send($user, $user->email, new PackageExpiryReminderMail($user));
            $reminderCount++;
        }

        return [
            'expired_count' => $expiredCount,
            'reminder_count' => $reminderCount,
        ];
    }
}
