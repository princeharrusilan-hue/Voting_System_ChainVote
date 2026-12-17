<?php

namespace App\Policies;

use App\Models\Election;
use App\Models\User;

class ElectionPolicy
{
    public function update(User $user, Election $election): bool
    {
        return $user->isAdmin() && ! $election->isClosed();
    }

    public function delete(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->isDraft();
    }

    /** Adding/removing positions or candidates: only before voting starts. */
    public function modifyStructure(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->isDraft();
    }

    /** Start/end dates: admin or COMELEC, until the election is closed. */
    public function editSchedule(User $user, Election $election): bool
    {
        return ($user->isAdmin() || $user->isComelec()) && ! $election->isClosed();
    }

    /** Tamper demo: admin, demo elections only, feature flag on. */
    public function tamper(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->is_demo && config('blockchain.tamper_demo');
    }
}
