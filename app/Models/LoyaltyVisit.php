<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One point: one customer, one business, one local day (unique key in the database). */
class LoyaltyVisit extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['local_date' => 'date', 'visited_at' => 'datetime', 'signals' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCustomer::class, 'loyalty_customer_id');
    }

    public function tapToken(): BelongsTo
    {
        return $this->belongsTo(TapToken::class);
    }

    /** The staff member who confirmed the purchase (null for NTAG 424 taps and points given before cashier confirmation). */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
