<?php

namespace App\Http\Controllers\Member;

use App\Enums\ConnectionStatus;
use App\Http\Controllers\Controller;
use App\Models\ConnectionRequest;
use App\Models\User;
use App\Services\ConnectionService;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConnectionRequestController extends Controller
{
    public function index(Request $request, ConnectionService $connectionService, QuotaService $quotaService): View
    {
        $viewer = $request->user();

        $receivedPending = ConnectionRequest::query()
            ->where('recipient_id', $viewer->id)
            ->where('status', ConnectionStatus::Pending)
            ->with(['sender.profile.city', 'sender.profile.caste'])
            ->latest()
            ->get();

        $sentRequests = ConnectionRequest::query()
            ->where('sender_id', $viewer->id)
            ->whereIn('status', [ConnectionStatus::Pending->value, ConnectionStatus::Rejected->value, ConnectionStatus::Cancelled->value])
            ->with(['recipient.profile.city', 'recipient.profile.caste'])
            ->latest()
            ->get();

        $acceptedConnections = ConnectionRequest::query()
            ->where('status', ConnectionStatus::Accepted)
            ->where(function ($q) use ($viewer): void {
                $q->where('sender_id', $viewer->id)->orWhere('recipient_id', $viewer->id);
            })
            ->with(['sender.profile.city', 'recipient.profile.city'])
            ->latest('responded_at')
            ->get()
            ->map(function (ConnectionRequest $item) use ($viewer, $connectionService): array {
                $other = $item->otherParty($viewer);

                return [
                    'connection' => $item,
                    'other' => $other,
                    'can_view_whatsapp' => $other !== null && $connectionService->canViewWhatsApp($viewer, $other),
                ];
            });

        $removedConnections = ConnectionRequest::query()
            ->where('status', ConnectionStatus::AdminRemoved)
            ->where(function ($q) use ($viewer): void {
                $q->where('sender_id', $viewer->id)->orWhere('recipient_id', $viewer->id);
            })
            ->with(['sender', 'recipient'])
            ->latest('admin_removed_at')
            ->get();

        return view('member.requests', [
            'receivedPending' => $receivedPending,
            'sentRequests' => $sentRequests,
            'acceptedConnections' => $acceptedConnections,
            'removedConnections' => $removedConnections,
            'usage' => $quotaService->getUsageSummary($viewer),
        ]);
    }

    public function store(Request $request, User $user, ConnectionService $connectionService): RedirectResponse
    {
        Gate::authorize('view', $user);

        $connectionService->sendRequest($request->user(), $user);

        return back()->with('status', "Connection request sent to {$user->name}.");
    }

    public function accept(Request $request, ConnectionRequest $connectionRequest, ConnectionService $connectionService): RedirectResponse
    {
        Gate::authorize('respond', $connectionRequest);
        $connectionService->acceptRequest($request->user(), $connectionRequest);

        return back()->with('status', 'Connection request accepted. WhatsApp contact access is now enabled while both accounts remain active.');
    }

    public function reject(Request $request, ConnectionRequest $connectionRequest, ConnectionService $connectionService): RedirectResponse
    {
        Gate::authorize('respond', $connectionRequest);
        $connectionService->rejectRequest($request->user(), $connectionRequest);

        return back()->with('status', 'Connection request rejected.');
    }

    public function cancel(Request $request, ConnectionRequest $connectionRequest, ConnectionService $connectionService): RedirectResponse
    {
        Gate::authorize('cancel', $connectionRequest);
        $connectionService->cancelRequest($request->user(), $connectionRequest);

        return back()->with('status', 'Pending connection request cancelled. Daily request usage is not refunded.');
    }
}
