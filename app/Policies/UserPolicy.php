<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $target): bool
    {
        if ($user->is($target)) {
            return true;
        }

        return $user->isOwner() && ! $target->isSuperAdmin() && $user->belongsToBusiness($target->business_id);
    }

    /** Owners manage their own staff only. */
    public function update(User $user, User $target): bool
    {
        return $user->isOwner() && $target->isStaff() && $user->belongsToBusiness($target->business_id);
    }

    public function managePermissions(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    public function suspend(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return false;
    }
}
