<?php

namespace App\Services;

use App\Enums\ConnectionStatus;
use App\Models\ConnectionRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConnectionService
{
    public function __construct(
        private readonly QuotaService $quotaService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function findBetween(User $first, User $second): ?ConnectionRequest
    {
        return ConnectionRequest::query()
            ->where(function ($q) use ($first, $second): void {
                $q->where('sender_id', $first->id)->where('recipient_id', $second->id);
            })
            ->orWhere(function ($q) use ($first, $second): void {
                $q->where('sender_id', $second->id)->where('recipient_id', $first->id);
            })
            ->first();
    }

    public function canViewWhatsApp(User $viewer, User $target): bool
    {
        if (! $viewer->isActiveMember() || ! $target->isActiveMember()) {
            return false;
        }

        return ConnectionRequest::query()
            ->where('status', ConnectionStatus::Accepted)
            ->where(function ($q) use ($viewer, $target): void {
                $q->where(function ($pair) use ($viewer, $target): void {
                    $pair->where('sender_id', $viewer->id)->where('recipient_id', $target->id);
                })->orWhere(function ($pair) use ($viewer, $target): void {
                    $pair->where('sender_id', $target->id)->where('recipient_id', $viewer->id);
                });
            })
            ->exists();
    }

    public function sendRequest(User $sender, User $recipient): ConnectionRequest
    {
        if ($sender->id === $recipient->id) {
            throw ValidationException::withMessages(['request' => 'You cannot send a connection request to yourself.']);
        }

        if (! $sender->isEligibleForDirectory() || ! $recipient->isEligibleForDirectory()) {
            throw ValidationException::withMessages(['request' => 'Both accounts must be active and eligible to connect.']);
        }

        if ($sender->gender === $recipient->gender) {
            throw ValidationException::withMessages(['request' => 'Connection requests are restricted to opposite-gender members.']);
        }

        $connection = DB::transaction(function () use ($sender, $recipient): ConnectionRequest {
            // Lock sender's existing requests/pair to prevent concurrent duplicates
            $sameDirectionExists = ConnectionRequest::query()
                ->where('sender_id', $sender->id)
                ->where('recipient_id', $recipient->id)
                ->lockForUpdate()
                ->exists();

            if ($sameDirectionExists) {
                throw ValidationException::withMessages([
                    'request' => 'You have already sent a request to this member previously.',
                ]);
            }

            $blockingReverseExists = ConnectionRequest::query()
                ->where('sender_id', $recipient->id)
                ->where('recipient_id', $sender->id)
                ->whereIn('status', [
                    ConnectionStatus::Pending->value,
                    ConnectionStatus::Accepted->value,
                    ConnectionStatus::AdminRemoved->value,
                ])
                ->lockForUpdate()
                ->exists();

            if ($blockingReverseExists) {
                throw ValidationException::withMessages([
                    'request' => 'A connection or active/removed request already exists with this member.',
                ]);
            }

            $this->quotaService->consumeRequestQuotaOrFail($sender);

            return ConnectionRequest::query()->create([
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'status' => ConnectionStatus::Pending,
            ]);
        });

        $this->notificationService->send(
            $recipient,
            'request_received',
            'New Connection Request',
            "{$sender->name} ({$sender->registration_number}) sent you a connection request.",
            ConnectionRequest::class,
            $connection->id
        );

        return $connection;
    }

    public function acceptRequest(User $recipient, ConnectionRequest $connectionRequest): ConnectionRequest
    {
        if ($connectionRequest->recipient_id !== $recipient->id) {
            abort(403);
        }

        if ($connectionRequest->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['request' => 'Only pending requests can be accepted.']);
        }

        DB::transaction(function () use ($connectionRequest): void {
            $connectionRequest->update([
                'status' => ConnectionStatus::Accepted,
                'responded_at' => now(),
            ]);

            $this->notificationService->send(
                $connectionRequest->sender,
                'request_accepted',
                'Connection Request Accepted',
                "{$connectionRequest->recipient->name} ({$connectionRequest->recipient->registration_number}) accepted your connection request.",
                ConnectionRequest::class,
                $connectionRequest->id
            );
        });

        return $connectionRequest->refresh();
    }

    public function rejectRequest(User $recipient, ConnectionRequest $connectionRequest): ConnectionRequest
    {
        if ($connectionRequest->recipient_id !== $recipient->id) {
            abort(403);
        }

        if ($connectionRequest->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['request' => 'Only pending requests can be rejected.']);
        }

        DB::transaction(function () use ($connectionRequest): void {
            $connectionRequest->update([
                'status' => ConnectionStatus::Rejected,
                'responded_at' => now(),
            ]);

            $this->notificationService->send(
                $connectionRequest->sender,
                'request_rejected',
                'Connection Request Rejected',
                "{$connectionRequest->recipient->name} ({$connectionRequest->recipient->registration_number}) declined your connection request.",
                ConnectionRequest::class,
                $connectionRequest->id
            );
        });

        return $connectionRequest->refresh();
    }

    public function cancelRequest(User $sender, ConnectionRequest $connectionRequest): ConnectionRequest
    {
        if ($connectionRequest->sender_id !== $sender->id) {
            abort(403);
        }

        if ($connectionRequest->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['request' => 'Only pending requests can be cancelled.']);
        }

        DB::transaction(function () use ($connectionRequest): void {
            $connectionRequest->update([
                'status' => ConnectionStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $this->notificationService->send(
                $connectionRequest->recipient,
                'request_cancelled',
                'Connection Request Cancelled',
                "{$connectionRequest->sender->name} ({$connectionRequest->sender->registration_number}) withdrew their pending connection request.",
                ConnectionRequest::class,
                $connectionRequest->id
            );
        });

        return $connectionRequest->refresh();
    }

    public function adminRemoveConnection(User $admin, ConnectionRequest $connectionRequest, ?string $reason = null): ConnectionRequest
    {
        if ($connectionRequest->status !== ConnectionStatus::Accepted) {
            throw ValidationException::withMessages(['request' => 'Only accepted connections can be removed by Admin.']);
        }

        DB::transaction(function () use ($admin, $connectionRequest, $reason): void {
            $connectionRequest->update([
                'status' => ConnectionStatus::AdminRemoved,
                'admin_removed_at' => now(),
                'admin_removed_by' => $admin->id,
                'admin_removal_reason' => $reason,
            ]);

            $body = 'An accepted connection was removed by Admin. WhatsApp contact access has been revoked.';
            if (filled($reason)) {
                $body .= ' Reason: '.$reason;
            }

            $this->notificationService->send(
                $connectionRequest->sender,
                'connection_admin_removed',
                'Connection Removed by Admin',
                $body,
                ConnectionRequest::class,
                $connectionRequest->id
            );

            $this->notificationService->send(
                $connectionRequest->recipient,
                'connection_admin_removed',
                'Connection Removed by Admin',
                $body,
                ConnectionRequest::class,
                $connectionRequest->id
            );

            $this->auditLogService->record(
                $admin,
                'ADMIN_REMOVED_CONNECTION',
                ConnectionRequest::class,
                $connectionRequest->id,
                "Admin removed accepted connection #{$connectionRequest->id}."
            );
        });

        return $connectionRequest->refresh();
    }
}
