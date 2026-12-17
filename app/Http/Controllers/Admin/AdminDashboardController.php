<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\Caste;
use App\Models\City;
use App\Models\EmailLog;
use App\Models\QueryConversation;
use App\Models\Review;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $membersQuery = User::query()->where('role', UserRole::User);

        $stats = [
            'total' => (clone $membersQuery)->count(),
            'pending_approval' => (clone $membersQuery)->where('status', AccountStatus::PendingApproval)->count(),
            'active' => (clone $membersQuery)->where('status', AccountStatus::Active)->count(),
            'rejected' => (clone $membersQuery)->where('status', AccountStatus::Rejected)->count(),
            'suspended' => (clone $membersQuery)->where('status', AccountStatus::Suspended)->count(),
            'pending_deletion' => (clone $membersQuery)->where('status', AccountStatus::PendingDeletion)->count(),
            'inactive' => (clone $membersQuery)->where('status', AccountStatus::Inactive)->count(),
            'deleted' => User::onlyTrashed()->where('role', UserRole::User)->count(),
            'cities' => City::query()->count(),
            'castes' => Caste::query()->count(),
            'failed_emails' => EmailLog::query()->where('status', 'failed')->count(),
            'services' => Service::query()->count(),
            'open_queries' => QueryConversation::query()->count(),
            'active_reviews' => Review::query()->where('status', Review::STATUS_ACTIVE)->count(),
            'pending_stories' => SuccessStory::query()->where('status', SuccessStory::STATUS_PENDING)->count(),
            'latest_backup' => BackupRun::query()->latest('started_at')->first(),
        ];

        $recentPending = User::query()
            ->where('role', UserRole::User)
            ->where('status', AccountStatus::PendingApproval)
            ->with(['profile.city', 'profile.caste'])
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentPending' => $recentPending,
        ]);
    }
}
