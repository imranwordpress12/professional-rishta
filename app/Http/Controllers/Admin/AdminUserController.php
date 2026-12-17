<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\ConnectionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveUserRequest;
use App\Http\Requests\Admin\ChangeUserPackageRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserEmailRequest;
use App\Models\Caste;
use App\Models\City;
use App\Models\ConnectionRequest;
use App\Models\Package;
use App\Models\User;
use App\Services\AccountLifecycleService;
use App\Services\CnicSecurityService;
use App\Services\ConnectionService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::withTrashed()
            ->where('role', UserRole::User)
            ->with(['profile.city', 'profile.caste', 'currentPackage']);

        if (filled($request->query('search'))) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('registration_number', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        if (filled($request->query('status'))) {
            $query->where('status', (string) $request->query('status'));
        }

        if (filled($request->query('gender'))) {
            $query->where('gender', (string) $request->query('gender'));
        }

        return view('admin.users.index', [
            'users' => $query->latest('id')->paginate(15)->withQueryString(),
            'packages' => Package::query()->orderBy('display_order')->get(),
            'statuses' => AccountStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'cities' => City::query()->orderBy('sort_order')->orderBy('name')->get(),
            'castes' => Caste::query()->orderBy('sort_order')->orderBy('name')->get(),
            'packages' => Package::query()->orderBy('display_order')->get(),
        ]);
    }

    public function store(StoreUserRequest $request, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $data = $request->validated();
        $package = isset($data['package_id']) ? Package::query()->find($data['package_id']) : null;

        $member = $lifecycleService->createMemberByAdmin(
            $request->user(),
            $data,
            $package,
            $request->file('photo')
        );

        return redirect()
            ->route('admin.users.show', $member->id)
            ->with('status', "Member {$member->registration_number} created successfully.");
    }

    public function show(int $userId, CnicSecurityService $cnicSecurityService): View
    {
        /** @var User $member */
        $member = User::withTrashed()
            ->where('role', UserRole::User)
            ->with(['profile.city', 'profile.caste', 'currentPackage', 'packageAssignments.package'])
            ->findOrFail($userId);

        $decryptedCnic = filled($member->cnic_encrypted)
            ? $cnicSecurityService->decrypt($member->cnic_encrypted)
            : 'N/A';

        $acceptedConnections = ConnectionRequest::query()
            ->where('status', ConnectionStatus::Accepted)
            ->where(function ($query) use ($member): void {
                $query->where('sender_id', $member->id)
                    ->orWhere('recipient_id', $member->id);
            })
            ->with(['sender', 'recipient'])
            ->latest('responded_at')
            ->get();

        return view('admin.users.show', [
            'member' => $member,
            'decryptedCnic' => $decryptedCnic,
            'packages' => Package::query()->orderBy('display_order')->get(),
            'acceptedConnections' => $acceptedConnections,
        ]);
    }

    public function approve(ApproveUserRequest $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $package = Package::query()->findOrFail($request->validated('package_id'));

        $lifecycleService->approveMember($request->user(), $member, $package, $request->validated('notes'));

        return back()->with('status', "Member {$member->registration_number} approved with package {$package->name}.");
    }

    public function reject(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->rejectMember($request->user(), $member, $request->input('rejection_reason'));

        return back()->with('status', "Member {$member->registration_number} rejected. Registration number and CNIC remain reserved.");
    }

    public function restore(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->restoreRejectedMember($request->user(), $member);

        return back()->with('status', "Member {$member->registration_number} restored to Pending Approval.");
    }

    public function suspend(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $request->validate([
            'suspension_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->suspendMember($request->user(), $member, $request->input('suspension_reason'));

        return back()->with('status', "Member {$member->registration_number} suspended.");
    }

    public function reactivate(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $request->validate([
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $package = $request->filled('package_id') ? Package::query()->find($request->input('package_id')) : null;

        $lifecycleService->reactivateMember($request->user(), $member, $package, $request->input('notes'));

        return back()->with('status', "Member {$member->registration_number} reactivated.");
    }

    public function changePackage(ChangeUserPackageRequest $request, int $userId, SubscriptionService $subscriptionService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $package = Package::query()->findOrFail($request->validated('package_id'));

        $subscriptionService->changePackage(
            $request->user(),
            $member,
            $package,
            $request->validated('notes')
        );

        return back()->with('status', "Package changed to {$package->name}; daily usage reset immediately.");
    }

    public function removeConnection(Request $request, ConnectionRequest $connectionRequest, ConnectionService $connectionService): RedirectResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $connectionService->adminRemoveConnection(
            $request->user(),
            $connectionRequest,
            $request->input('reason')
        );

        return back()->with('status', 'Accepted connection removed. WhatsApp access revoked for both members.');
    }

    public function updateEmail(UpdateUserEmailRequest $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::withTrashed()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->updateMemberEmail($request->user(), $member, (string) $request->validated('email'));

        return back()->with('status', "Email updated for {$member->registration_number}.");
    }

    public function approveDeletion(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->approveDeletionRequest($request->user(), $member);

        return back()->with('status', "Account closure approved for {$member->registration_number} (status set to Inactive; records retained).");
    }

    public function rejectDeletion(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->rejectDeletionRequest($request->user(), $member);

        return back()->with('status', "Deletion request rejected for {$member->registration_number}.");
    }

    public function removePhoto(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $member = User::query()->where('role', UserRole::User)->with('profile')->findOrFail($userId);
        $lifecycleService->removeMemberPhotoByAdmin($request->user(), $member, $request->input('reason'));

        return back()->with('status', "Profile picture removed for {$member->registration_number} and owner notified.");
    }

    public function destroy(Request $request, int $userId, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $member = User::query()->where('role', UserRole::User)->findOrFail($userId);
        $lifecycleService->softDeleteMember($request->user(), $member);

        return redirect()->route('admin.users.index')
            ->with('status', "Member {$member->registration_number} soft-deleted. Records retained for Admin history.");
    }
}
