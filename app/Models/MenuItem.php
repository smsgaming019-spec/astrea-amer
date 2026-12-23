<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One product or service in the digital menu. */
class MenuItem extends Model
{
    use BelongsToBusiness;

    /** Per business. */
    public const MAX = 300;

    protected $guarded = ['*'];

    /** The lower price while a linked offer or event is live. Set by MenuService, never stored. */
    public ?float $livePrice = null;

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function getLabelAttribute(): string
    {
        return (string) (app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }

    public function getDescriptionAttribute(): ?string
    {
        return (app()->getLocale() === 'ar' ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar)) ?: null;
    }
}
