<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A timed event (Happy Hour, Black Friday…). While live, the page shows its banner with a countdown. */
class Event extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['happy_hour', 'black_friday', 'holiday', 'anniversary', 'custom'];

    public const MAX_ITEMS = 6;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EventOffer::class)->orderBy('sort');
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function getLabelAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }

    public function getBannerAttribute(): ?string
    {
        $ar = app()->getLocale() === 'ar';

        return ($ar ? ($this->banner_ar ?: $this->banner_en) : ($this->banner_en ?: $this->banner_ar)) ?: null;
    }

    public function isInWindow(?\DateTimeInterface $at = null): bool
    {
        $at ??= now();

        return $this->status === 'active' && $this->starts_at <= $at && $this->ends_at > $at;
    }
}
