<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A purchase waiting for the cashier (unified brief part 4). Created by a verified tap + PIN; the point is
 * given only when a staff member with the cashier permission confirms it. Pending claims expire.
 */
class LoyaltyClaim extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['signals' => 'array', 'requested_at' => 'datetime', 'expires_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCustomer::class, 'loyalty_customer_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isLive(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }

    /** pending | confirmed | rejected | expired (a pending claim past its time counts as expired). */
    public function state(): string
    {
        return $this->status === 'pending' && ! $this->expires_at->isFuture() ? 'expired' : $this->status;
    }
}
