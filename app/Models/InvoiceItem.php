<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolated through its parent invoice: only items of invoices visible to the current tenant are returned.
 */
class InvoiceItem extends Model
{
    protected $fillable = ['description', 'quantity', 'unit_price', 'total'];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_via_invoice', function (Builder $builder) {
            $builder->whereHas('invoice');
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
