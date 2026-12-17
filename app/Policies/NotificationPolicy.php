<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $user->isAdmin() || ($user->isActiveMember() && $notification->user_id === $user->id);
    }

    public function delete(User $user, Notification $notification): bool
    {
        // Users cannot manually delete notifications; only Admin can manage/delete them (RULES.md §12).
        return $user->isAdmin();
    }
}
