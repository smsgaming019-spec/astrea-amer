<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return false; // Super Admin only (Gate::before).
    }

    public function view(User $user, Business $business): bool
    {
        return $user->belongsToBusiness($business->id);
    }

    public function update(User $user, Business $business): bool
    {
        return $user->isOwner() && $user->belongsToBusiness($business->id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Business $business): bool
    {
        return false;
    }

    public function suspend(User $user, Business $business): bool
    {
        return false;
    }
}
