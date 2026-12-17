<?php

namespace App\Policies;

use App\Models\QueryConversation;
use App\Models\User;

class QueryConversationPolicy
{
    public function view(User $user, QueryConversation $conversation): bool
    {
        return $user->isAdmin() || $conversation->user_id === $user->id;
    }

    public function reply(User $user, QueryConversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
