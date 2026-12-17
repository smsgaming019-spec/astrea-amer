<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** The reward earned on the 7th visit of a cycle. The prize is decided only on the server. */
class LoyaltyReward extends Model
{
    use BelongsToBusiness;

    public const GAMES = ['wheel' => 'spin_wheel', 'scratch' => 'scratch_win']; // game => feature key

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['earned_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCustomer::class, 'loyalty_customer_id');
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    public function code(): HasOne
    {
        return $this->hasOne(RedemptionCode::class);
    }
}
