<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Models\Scopes\BusinessScope;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantViolation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Server-side tenant isolation for every business-owned model.
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope(new BusinessScope);

        static::creating(function ($model) {
            $tenant = app(TenantContext::class);

            if ($tenant->isPlatform()) {
                if (empty($model->business_id)) {
                    throw new TenantViolation('business_id is required.');
                }

                return;
            }

            if ($tenant->businessId() === null) {
                throw new TenantViolation('No business context.');
            }

            if (! empty($model->business_id) && (int) $model->business_id !== $tenant->businessId()) {
                throw new TenantViolation('Cannot write data for another business.');
            }

            $model->business_id = $tenant->businessId();
        });

        static::updating(function ($model) {
            if ($model->isDirty('business_id') && ! app(TenantContext::class)->isPlatform()) {
                throw new TenantViolation('Cannot move data to another business.');
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
