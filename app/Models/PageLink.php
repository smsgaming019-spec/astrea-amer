<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class PageLink extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['menu', 'instagram', 'tiktok', 'facebook', 'whatsapp', 'whatsapp_group', 'google_review', 'maps', 'custom'];

    /** Icons the owner can pick for a link (generic shapes, not brand logos). */
    public const ICONS = ['menu', 'instagram', 'tiktok', 'facebook', 'whatsapp', 'whatsapp_group', 'google_review', 'maps', 'custom', 'phone', 'star', 'none'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    /** The visible label: the owner's own label, otherwise the standard name of the link type. */
    public function label(): string
    {
        $own = app()->getLocale() === 'ar' ? ($this->label_ar ?: $this->label_en) : ($this->label_en ?: $this->label_ar);

        return $own ?: __('page.link_type.'.$this->type);
    }
}
