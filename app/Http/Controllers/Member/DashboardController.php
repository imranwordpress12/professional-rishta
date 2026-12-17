<?php

namespace App\Http\Controllers\Member;

use App\Enums\ConnectionStatus;
use App\Http\Controllers\Controller;
use App\Models\ConnectionRequest;
use App\Models\Notification;
use App\Models\SiteSetting;
use App\Models\Wishlist;
use App\Services\ConnectionService;
use App\Services\NotificationService;
use App\Services\QuotaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        QuotaService $quotaService,
        ConnectionService $connectionService
    ): View {
        $user = $request->user()->load(['profile.city', 'profile.caste', 'currentPackage']);
        $todayPkt = Carbon::now('Asia/Karachi')->startOfDay();
        $remainingDays = $user->subscription_expires_on !== null
            ? max(0, (int) $todayPkt->diffInDays($user->subscription_expires_on->copy()->startOfDay(), false))
            : 0;

        $wishlistItems = $user->wishlists()
            ->with(['targetUser.profile.city', 'targetUser.profile.caste'])
            ->latest('created_at')
            ->get()
            ->filter(fn (Wishlist $item) => $item->targetUser !== null && $item->targetUser->isEligibleForDirectory());

        $acceptedConnections = ConnectionRequest::query()
            ->where('status', ConnectionStatus::Accepted)
            ->where(function ($q) use ($user): void {
                $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id);
            })
            ->with(['sender.profile.city', 'recipient.profile.city'])
            ->latest('responded_at')
            ->get()
            ->map(function (ConnectionRequest $item) use ($user, $connectionService): array {
                $other = $item->otherParty($user);

                return [
                    'connection' => $item,
                    'other' => $other,
                    'can_view_whatsapp' => $other !== null && $connectionService->canViewWhatsApp($user, $other),
                ];
            });

        $notifications = $user->dashboardNotifications()
            ->latest()
            ->limit(15)
            ->get();

        return view('member.dashboard', [
            'user' => $user,
            'remainingDays' => $remainingDays,
            'usage' => $quotaService->getUsageSummary($user),
            'wishlistItems' => $wishlistItems,
            'acceptedConnections' => $acceptedConnections,
            'notifications' => $notifications,
            'unreadCount' => $user->dashboardNotifications()->whereNull('read_at')->count(),
            'adminWhatsapp' => SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number')),
        ]);
    }

    public function suspended(Request $request): View
    {
        return view('member.suspended', [
            'user' => $request->user(),
        ]);
    }

    public function markNotificationRead(Notification $notification, NotificationService $notificationService): RedirectResponse
    {
        Gate::authorize('view', $notification);
        $notificationService->markRead($notification);

        return back()->with('status', 'Notification marked as read.');
    }
}
