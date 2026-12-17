<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->reviewer_id
            && $review->status === Review::STATUS_ACTIVE;
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->update($user, $review);
    }
}
