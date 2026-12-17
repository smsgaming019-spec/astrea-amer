<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of an event: a discount, a free item or a special price, optionally pointing at an offer. */
class EventOffer extends Model
{
    use BelongsToBusiness;

    public const KINDS = ['discount', 'free_item', 'special_price'];

    protected $guarded = ['*'];

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function getDescriptionAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar));
    }
}
