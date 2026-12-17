<?php

namespace App\Policies;

use App\Models\ActivationRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksTenant;

class ActivationRequestPolicy
{
    use ChecksTenant;

    public function view(User $user, ActivationRequest $request): bool
    {
        return $this->sameBusiness($user, $request);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    /** Only Super Admin approves or rejects (unlock). */
    public function decide(User $user, ActivationRequest $request): bool
    {
        return false;
    }
}
