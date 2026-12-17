<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A signal for the owner to review. Flags reduce fraud; they do not prove it. */
class FraudFlag extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['multi_account_device', 'rapid_repeat', 'location_mismatch', 'counter_replay', 'token_reuse', 'qr_scan', 'odd_pattern'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['details' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCustomer::class, 'loyalty_customer_id');
    }
}
