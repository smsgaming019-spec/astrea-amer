<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One phone of one loyalty customer that agreed to get this business's offers. */
class PushSubscription extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    protected $hidden = ['endpoint', 'public_key', 'auth_secret'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCustomer::class, 'loyalty_customer_id');
    }
}
