<?php

namespace App\Models\Scopes;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BusinessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app(TenantContext::class);

        if ($tenant->isPlatform()) {
            return;
        }

        $column = $model->qualifyColumn('business_id');

        if ($tenant->businessId() === null) {
            // Fail closed: no tenant known, no rows.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($column, $tenant->businessId());
    }
}
