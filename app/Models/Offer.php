<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product or service offer shown in the page's slider between its start and end. */
class Offer extends Model
{
    use BelongsToBusiness;

    public const MAX = 30;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'published_at' => 'datetime', 'is_active' => 'boolean', 'old_price' => 'decimal:2', 'new_price' => 'decimal:2'];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function getDescriptionAttribute(): ?string
    {
        return (app()->getLocale() === 'ar' ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar)) ?: null;
    }

    /** Whole percent off, only when there is a real, higher old price. */
    public function discountPercent(): ?int
    {
        if ($this->old_price === null || $this->new_price === null || (float) $this->old_price <= (float) $this->new_price) {
            return null;
        }
        $percent = (int) round((1 - (float) $this->new_price / (float) $this->old_price) * 100);

        return $percent > 0 ? $percent : null;
    }

    public function getLabelAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }

    /** Within its own dates and switched on (campaign control is applied by PageComposer). */
    public function isInWindow(?\DateTimeInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_active && (! $this->starts_at || $this->starts_at <= $at) && (! $this->ends_at || $this->ends_at > $at);
    }

    /**
     * draft (never published) | paused (published, switched off) | scheduled | live | ended.
     * Campaign control is shown separately by the offers screen.
     */
    public function state(?\DateTimeInterface $at = null): string
    {
        $at ??= now();
        if (! $this->is_active) {
            return $this->published_at ? 'paused' : 'draft';
        }
        if ($this->ends_at && $this->ends_at <= $at) {
            return 'ended';
        }

        return $this->starts_at && $this->starts_at > $at ? 'scheduled' : 'live';
    }
}
