<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One notification to one phone. "sent" = accepted by Google/Apple/Mozilla; we cannot see if the phone showed it. */
class PushDelivery extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(PushMessage::class, 'push_message_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(PushSubscription::class, 'push_subscription_id');
    }
}
