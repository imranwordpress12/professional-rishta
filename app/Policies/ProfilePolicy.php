<?php

namespace App\Policies;

use App\Models\User;

class ProfilePolicy
{
    /**
     * Determine whether $viewer can access $target's profile photo or full profile.
     * Enforces opposite-gender isolation and active eligibility server-side.
     */
    public function view(User $viewer, User $target): bool
    {
        if ($viewer->isAdmin()) {
            return true;
        }

        if ($viewer->id === $target->id) {
            return $viewer->isActiveMember();
        }

        if (! $viewer->isEligibleForDirectory() || ! $target->isEligibleForDirectory()) {
            return false;
        }

        return $viewer->gender !== null
            && $target->gender !== null
            && $viewer->gender !== $target->gender;
    }

    public function update(User $viewer, User $target): bool
    {
        return $viewer->id === $target->id && $viewer->isActiveMember();
    }
}
