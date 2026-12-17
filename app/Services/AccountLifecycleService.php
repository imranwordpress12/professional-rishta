<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\PackageActionType;
use App\Enums\UserRole;
use App\Mail\AccountApprovedMail;
use App\Mail\AccountRejectedMail;
use App\Mail\RegistrationSubmittedMail;
use App\Models\Package;
use App\Models\PackageAssignment;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountLifecycleService
{
    public function __construct(
        private readonly RegistrationNumberService $registrationNumberService,
        private readonly CnicSecurityService $cnicSecurityService,
        private readonly MediaStorageService $mediaStorageService,
        private readonly EmailDispatchService $emailDispatchService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
        private readonly SubscriptionService $subscriptionService,
    ) {}

    /**
     * Register a new matrimonial member with sequential PR* number and Pending Approval status.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerMember(array $data, ?UploadedFile $photo = null): User
    {
        $cnicHash = $this->cnicSecurityService->hash((string) $data['cnic']);
        if (User::withTrashed()->where('cnic_hash', $cnicHash)->exists()) {
            throw ValidationException::withMessages([
                'cnic' => 'An account with this CNIC already exists. Please contact Admin.',
            ]);
        }

        $normalizedEmail = strtolower(trim((string) $data['email']));
        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already registered.',
            ]);
        }

        $photoPath = $photo !== null ? $this->mediaStorageService->storeProfilePhoto($photo) : null;

        try {
            /** @var User $user */
            $user = DB::transaction(function () use ($data, $cnicHash, $normalizedEmail, $photoPath): User {
                $registrationNumber = $this->registrationNumberService->allocate();

                $user = new User([
                    'name' => trim((string) $data['name']),
                    'email' => $normalizedEmail,
                    'password' => Hash::make((string) $data['password']),
                    'whatsapp_number' => trim((string) $data['whatsapp_number']),
                    'gender' => $data['gender'],
                ]);

                $user->role = UserRole::User;
                $user->registration_number = $registrationNumber;
                $user->cnic_encrypted = $this->cnicSecurityService->encrypt((string) $data['cnic']);
                $user->cnic_hash = $cnicHash;
                $user->cnic_last4 = $this->cnicSecurityService->last4((string) $data['cnic']);
                $user->status = AccountStatus::PendingApproval;
                $user->quota_cycle = 1;
                $user->save();

                $profile = $this->createProfileRecord($user, $data, $photoPath);
                if ($profile->hasMandatoryFieldsComplete()) {
                    $user->profile_completed_at = now();
                    $user->save();
                }

                return $user;
            });
        } catch (\Throwable $e) {
            if ($photoPath !== null) {
                $this->mediaStorageService->deleteProfilePhoto($photoPath);
            }

            throw $e;
        }

        $this->emailDispatchService->send($user, $user->email, new RegistrationSubmittedMail($user));

        return $user->load('profile');
    }

    /**
     * Admin creates a member directly from Admin Panel.
     *
     * @param  array<string, mixed>  $data
     */
    public function createMemberByAdmin(User $admin, array $data, ?Package $package = null, ?UploadedFile $photo = null): User
    {
        $cnicHash = $this->cnicSecurityService->hash((string) $data['cnic']);
        if (User::withTrashed()->where('cnic_hash', $cnicHash)->exists()) {
            throw ValidationException::withMessages([
                'cnic' => 'An account with this CNIC already exists. Please contact Admin.',
            ]);
        }

        $normalizedEmail = strtolower(trim((string) $data['email']));
        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already registered with another account.',
            ]);
        }

        $shouldActivate = ($data['status'] ?? AccountStatus::PendingApproval->value) === AccountStatus::Active->value;
        if ($shouldActivate && $package === null) {
            throw ValidationException::withMessages([
                'package_id' => 'A package assignment is mandatory to activate an account.',
            ]);
        }

        $photoPath = $photo !== null ? $this->mediaStorageService->storeProfilePhoto($photo) : null;

        try {
            /** @var User $user */
            $user = DB::transaction(function () use ($admin, $data, $cnicHash, $normalizedEmail, $photoPath, $shouldActivate, $package): User {
                $registrationNumber = $this->registrationNumberService->allocate();

                $user = new User([
                    'name' => trim((string) $data['name']),
                    'email' => $normalizedEmail,
                    'password' => Hash::make((string) $data['password']),
                    'whatsapp_number' => trim((string) $data['whatsapp_number']),
                    'gender' => $data['gender'],
                ]);

                $user->role = UserRole::User;
                $user->registration_number = $registrationNumber;
                $user->cnic_encrypted = $this->cnicSecurityService->encrypt((string) $data['cnic']);
                $user->cnic_hash = $cnicHash;
                $user->cnic_last4 = $this->cnicSecurityService->last4((string) $data['cnic']);
                $user->status = AccountStatus::PendingApproval;
                $user->quota_cycle = 1;
                $user->save();

                $profile = $this->createProfileRecord($user, $data, $photoPath);
                if ($profile->hasMandatoryFieldsComplete()) {
                    $user->profile_completed_at = now();
                    $user->save();
                }

                if ($shouldActivate && $package !== null) {
                    $this->applyPackageActivation($admin, $user, $package, PackageActionType::ApprovalAssignment, 'Created and activated by Admin');
                }

                $this->auditLogService->record(
                    $admin,
                    'ADMIN_CREATED_MEMBER',
                    User::class,
                    $user->id,
                    "Admin created member {$user->registration_number}."
                );

                return $user;
            });
        } catch (\Throwable $e) {
            if ($photoPath !== null) {
                $this->mediaStorageService->deleteProfilePhoto($photoPath);
            }

            throw $e;
        }

        if ($shouldActivate && $package !== null) {
            $this->emailDispatchService->send($user, $user->email, new AccountApprovedMail($user, $package));
        } else {
            $this->emailDispatchService->send($user, $user->email, new RegistrationSubmittedMail($user));
        }

        return $user->load('profile');
    }

    /**
     * Approve a pending (or restored) user with mandatory package assignment.
     */
    public function approveMember(User $admin, User $member, Package $package, ?string $notes = null): User
    {
        if (! in_array($member->status, [AccountStatus::PendingApproval, AccountStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only pending or rejected registrations can be approved through this action.',
            ]);
        }

        DB::transaction(function () use ($admin, $member, $package, $notes): void {
            $this->applyPackageActivation($admin, $member, $package, PackageActionType::ApprovalAssignment, $notes);

            $this->auditLogService->record(
                $admin,
                'MEMBER_APPROVED',
                User::class,
                $member->id,
                "Approved {$member->registration_number} with package {$package->name}."
            );
        });

        $member->refresh();
        $this->emailDispatchService->send($member, $member->email, new AccountApprovedMail($member, $package));

        return $member;
    }

    public function rejectMember(User $admin, User $member, ?string $reason = null): User
    {
        if ($member->status !== AccountStatus::PendingApproval) {
            throw ValidationException::withMessages([
                'status' => 'Only pending registrations can be rejected.',
            ]);
        }

        DB::transaction(function () use ($admin, $member, $reason): void {
            $member->status = AccountStatus::Rejected;
            $member->rejection_reason = $reason;
            $member->save();

            $this->auditLogService->record(
                $admin,
                'MEMBER_REJECTED',
                User::class,
                $member->id,
                "Rejected {$member->registration_number}. CNIC and registration number retained."
            );
        });

        $member->refresh();
        $this->emailDispatchService->send($member, $member->email, new AccountRejectedMail($member, $reason));

        return $member;
    }

    public function restoreRejectedMember(User $admin, User $member): User
    {
        if ($member->status !== AccountStatus::Rejected) {
            throw ValidationException::withMessages([
                'status' => 'Only rejected registrations can be restored for review.',
            ]);
        }

        DB::transaction(function () use ($admin, $member): void {
            $member->status = AccountStatus::PendingApproval;
            $member->save();

            $this->auditLogService->record(
                $admin,
                'MEMBER_RESTORED_TO_PENDING',
                User::class,
                $member->id,
                "Restored rejected registration {$member->registration_number} to Pending Approval."
            );
        });

        return $member->refresh();
    }

    public function suspendMember(User $admin, User $member, ?string $reason = null): User
    {
        if ($member->trashed() || $member->status === AccountStatus::Deleted) {
            throw ValidationException::withMessages(['status' => 'Deleted account cannot be suspended.']);
        }

        DB::transaction(function () use ($admin, $member, $reason): void {
            $member->status = AccountStatus::Suspended;
            $member->suspension_reason = $reason;
            $member->save();

            $this->auditLogService->record(
                $admin,
                'MEMBER_SUSPENDED',
                User::class,
                $member->id,
                "Suspended {$member->registration_number}."
            );
        });

        return $member->refresh();
    }

    /**
     * Reactivate a suspended or inactive member (preserving calendar-month rules).
     */
    public function reactivateMember(User $admin, User $member, ?Package $package = null, ?string $notes = null): User
    {
        if ($member->trashed() || $member->status === AccountStatus::Deleted) {
            throw ValidationException::withMessages(['status' => 'Deleted account cannot be reactivated.']);
        }

        if ($member->status === AccountStatus::Suspended && $member->hasValidSubscription() && $package === null) {
            DB::transaction(function () use ($admin, $member): void {
                $member->status = AccountStatus::Active;
                $member->suspension_reason = null;
                $member->save();

                $this->auditLogService->record(
                    $admin,
                    'MEMBER_UNSUSPENDED',
                    User::class,
                    $member->id,
                    "Reactivated suspended member {$member->registration_number} (subscription still valid)."
                );
            });

            return $member->refresh();
        }

        return $this->subscriptionService->renewAndReactivate($admin, $member, $package, $notes);
    }

    public function updateMemberEmail(User $admin, User $member, string $newEmail): User
    {
        $normalized = strtolower(trim($newEmail));

        $duplicateExists = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->where('id', '!=', $member->id)
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already registered with another account.',
            ]);
        }

        DB::transaction(function () use ($admin, $member, $normalized): void {
            $member->email = $normalized;
            $member->save();

            $this->auditLogService->record(
                $admin,
                'MEMBER_EMAIL_UPDATED',
                User::class,
                $member->id,
                "Admin updated email for {$member->registration_number}."
            );
        });

        return $member->refresh();
    }

    public function requestDeletion(User $member): User
    {
        DB::transaction(function () use ($member): void {
            $member->status = AccountStatus::PendingDeletion;
            $member->deletion_requested_at = now();
            $member->save();

            $this->auditLogService->record(
                $member,
                'MEMBER_REQUESTED_DELETION',
                User::class,
                $member->id,
                "Member {$member->registration_number} submitted account deletion request."
            );
        });

        return $member->refresh();
    }

    public function approveDeletionRequest(User $admin, User $member): User
    {
        if ($member->status !== AccountStatus::PendingDeletion) {
            throw ValidationException::withMessages(['status' => 'Account is not pending deletion.']);
        }

        DB::transaction(function () use ($admin, $member): void {
            $member->status = AccountStatus::Inactive;
            $member->inactive_reason = 'deletion_approved';
            $member->save();

            $this->auditLogService->record(
                $admin,
                'DELETION_REQUEST_APPROVED',
                User::class,
                $member->id,
                "Approved account closure for {$member->registration_number}; records retained."
            );
        });

        return $member->refresh();
    }

    public function rejectDeletionRequest(User $admin, User $member): User
    {
        if ($member->status !== AccountStatus::PendingDeletion) {
            throw ValidationException::withMessages(['status' => 'Account is not pending deletion.']);
        }

        DB::transaction(function () use ($admin, $member): void {
            if ($member->hasValidSubscription()) {
                $member->status = AccountStatus::Active;
                $member->inactive_reason = null;
            } else {
                $member->status = AccountStatus::Inactive;
                $member->inactive_reason = 'expired';
            }

            $member->deletion_requested_at = null;
            $member->save();

            $this->auditLogService->record(
                $admin,
                'DELETION_REQUEST_REJECTED',
                User::class,
                $member->id,
                "Rejected deletion request for {$member->registration_number}; status set to {$member->status->value}."
            );
        });

        return $member->refresh();
    }

    public function softDeleteMember(User $admin, User $member): void
    {
        if ($member->isAdmin()) {
            throw ValidationException::withMessages(['user' => 'The Admin account cannot be deleted.']);
        }

        DB::transaction(function () use ($admin, $member): void {
            $member->status = AccountStatus::Deleted;
            $member->save();
            $member->delete();

            $this->auditLogService->record(
                $admin,
                'MEMBER_SOFT_DELETED',
                User::class,
                $member->id,
                "Soft-deleted {$member->registration_number}; records retained for Admin history."
            );
        });
    }

    public function removeMemberPhotoByAdmin(User $admin, User $member, ?string $reason = null): void
    {
        $profile = $member->profile;
        if ($profile === null || blank($profile->photo_path)) {
            return;
        }

        $oldPath = $profile->photo_path;

        DB::transaction(function () use ($admin, $member, $profile, $reason): void {
            $profile->update(['photo_path' => null]);

            $body = 'Your profile picture was removed by Admin as it did not meet platform guidelines.';
            if (filled($reason)) {
                $body .= ' Reason: '.$reason;
            }

            $this->notificationService->send(
                $member,
                'photo_admin_removed',
                'Profile Picture Removed',
                $body,
                User::class,
                $member->id
            );

            $this->auditLogService->record(
                $admin,
                'ADMIN_REMOVED_PROFILE_PHOTO',
                User::class,
                $member->id,
                "Admin removed profile photo for {$member->registration_number}."
            );
        });

        $this->mediaStorageService->deleteProfilePhoto($oldPath);
    }

    private function applyPackageActivation(
        User $admin,
        User $member,
        Package $package,
        PackageActionType $actionType,
        ?string $notes
    ): void {
        $startsOn = Carbon::now('Asia/Karachi')->startOfDay();
        $expiresOn = $startsOn->copy()->addMonthNoOverflow();

        $member->status = AccountStatus::Active;
        $member->inactive_reason = null;
        $member->rejection_reason = null;
        $member->suspension_reason = null;
        $member->current_package_id = $package->id;
        $member->subscription_starts_on = $startsOn;
        $member->subscription_expires_on = $expiresOn;
        $member->expiry_reminder_3d_sent_for = null;
        $member->expiry_notice_sent_for = null;

        if ($actionType !== PackageActionType::ApprovalAssignment) {
            $member->quota_cycle = ($member->quota_cycle ?? 1) + 1;
        }

        $member->save();

        PackageAssignment::query()->create([
            'user_id' => $member->id,
            'package_id' => $package->id,
            'assigned_by_admin_id' => $admin->id,
            'action_type' => $actionType,
            'price_pkr_snapshot' => $package->price_pkr,
            'starts_on' => $startsOn->toDateString(),
            'expires_on' => $expiresOn->toDateString(),
            'notes' => $notes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createProfileRecord(User $user, array $data, ?string $photoPath): UserProfile
    {
        return UserProfile::query()->create([
            'user_id' => $user->id,
            'father_name' => trim((string) $data['father_name']),
            'mother_name' => trim((string) $data['mother_name']),
            'date_of_birth' => $data['date_of_birth'],
            'marital_status' => $data['marital_status'],
            'sect' => trim((string) $data['sect']),
            'caste_id' => (int) $data['caste_id'],
            'education' => trim((string) $data['education']),
            'job_business' => trim((string) $data['job_business']),
            'monthly_income_pkr' => isset($data['monthly_income_pkr']) ? (int) $data['monthly_income_pkr'] : null,
            'height' => trim((string) $data['height']),
            'complexion' => trim((string) $data['complexion']),
            'city_id' => (int) $data['city_id'],
            'residential_address' => isset($data['residential_address']) ? trim((string) $data['residential_address']) : null,
            'photo_path' => $photoPath,
            'father_profession' => $data['father_profession'] ?? null,
            'mother_profession' => $data['mother_profession'] ?? null,
            'total_siblings' => $data['total_siblings'] ?? null,
            'brothers_count' => $data['brothers_count'] ?? null,
            'sisters_count' => $data['sisters_count'] ?? null,
            'sibling_position' => $data['sibling_position'] ?? null,
            'family_details' => $data['family_details'] ?? null,
            'partner_preferred_age' => $data['partner_preferred_age'] ?? null,
            'partner_preferred_education' => $data['partner_preferred_education'] ?? null,
            'partner_preferred_location' => $data['partner_preferred_location'] ?? null,
            'partner_caste_preference' => $data['partner_caste_preference'] ?? null,
            'partner_sect_preference' => $data['partner_sect_preference'] ?? null,
            'partner_preferred_height' => $data['partner_preferred_height'] ?? null,
            'partner_marital_status' => $data['partner_marital_status'] ?? null,
            'partner_job_preference' => $data['partner_job_preference'] ?? null,
            'partner_family_preference' => $data['partner_family_preference'] ?? null,
            'partner_other_preferences' => $data['partner_other_preferences'] ?? null,
        ]);
    }
}
