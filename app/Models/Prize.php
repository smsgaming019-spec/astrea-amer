<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** A prize of the 7th-visit game. Active prizes' probabilities total exactly 100% (10000 basis points). */
class Prize extends Model
{
    use BelongsToBusiness;

    public const MAX = 12;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_no_prize' => 'boolean'];
    }

    public function getLabelAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }

    public function inStock(): bool
    {
        return $this->stock_remaining === null || $this->stock_remaining > 0;
    }
}
