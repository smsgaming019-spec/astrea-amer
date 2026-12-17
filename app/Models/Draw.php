<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One month's draw. Entries are name + phone only; nothing connects them to reviews or surveys. */
class Draw extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['drawn_at' => 'datetime', 'confirmed_at' => 'datetime'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DrawEntry::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(DrawEntry::class, 'winner_entry_id');
    }

    public function monthLabel(): string
    {
        return \Carbon\Carbon::createFromFormat('Y-m-d', $this->month.'-01')->locale(app()->getLocale())->translatedFormat('F Y');
    }

    public function getPrizeAttribute(): ?string
    {
        $ar = app()->getLocale() === 'ar';

        return ($ar ? ($this->prize_ar ?: $this->prize_en) : ($this->prize_en ?: $this->prize_ar)) ?: null;
    }
}
