<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One section of a business's digital menu (e.g. Coffee, Haircuts). */
class MenuCategory extends Model
{
    use BelongsToBusiness;

    public const MAX = 30;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort')->orderBy('id');
    }

    public function getLabelAttribute(): string
    {
        return (string) (app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }
}
