<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\DisableTwoFactorAuthentication as BaseDisable;

/**
 * Two-factor authentication can never be turned off for a Super Admin.
 */
class DisableTwoFactorAuthentication extends BaseDisable
{
    public function __invoke($user)
    {
        abort_if($user->isSuperAdmin(), 403);

        parent::__invoke($user);
    }
}
