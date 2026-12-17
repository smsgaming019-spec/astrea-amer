<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Second line of defence after the global scope: the record must belong to the user's business.
 * Super Admin is allowed through Gate::before.
 */
trait ChecksTenant
{
    protected function sameBusiness(User $user, Model $model): bool
    {
        return $user->belongsToBusiness($model->getAttribute('business_id'));
    }
}
