<?php

namespace App\Policies;

use App\Enums\ConnectionStatus;
use App\Models\ConnectionRequest;
use App\Models\User;

class ConnectionRequestPolicy
{
    public function respond(User $user, ConnectionRequest $connectionRequest): bool
    {
        return $user->isActiveMember()
            && $connectionRequest->recipient_id === $user->id
            && $connectionRequest->status === ConnectionStatus::Pending;
    }

    public function cancel(User $user, ConnectionRequest $connectionRequest): bool
    {
        return $user->isActiveMember()
            && $connectionRequest->sender_id === $user->id
            && $connectionRequest->status === ConnectionStatus::Pending;
    }
}
