<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * `label`: the Arabic name when the interface is Arabic (falling back to English), otherwise the English name.
 */
trait HasLocalizedName
{
    protected function label(): Attribute
    {
        return Attribute::get(fn () => app()->getLocale() === 'ar' && filled($this->name_ar ?? null) ? $this->name_ar : $this->name_en);
    }
}
