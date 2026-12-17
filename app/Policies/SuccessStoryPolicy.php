<?php

namespace App\Policies;

use App\Models\SuccessStory;
use App\Models\User;

class SuccessStoryPolicy
{
    public function update(User $user, SuccessStory $story): bool
    {
        return $user->id === $story->user_id
            && $story->status === SuccessStory::STATUS_PENDING;
    }
}
