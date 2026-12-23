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

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    /** What a product costs while this line is live: "-20%" / "20%" off, or a special price. Null when the text is neither. */
    public function priceFrom(float $base): ?float
    {
        $value = trim(str_replace(',', '', (string) $this->value));
        if ($this->kind === 'free_item') {
            return null;
        }
        if (preg_match('/^-?\s*(\d{1,2}(?:\.\d+)?)\s*%$/', $value, $m)) {
            return round($base * (1 - (float) $m[1] / 100), 2);
        }

        return $this->kind === 'special_price' && preg_match('/^(\d+(?:\.\d+)?)/', $value, $m) ? (float) $m[1] : null;
    }

    public function getDescriptionAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar));
    }
}
