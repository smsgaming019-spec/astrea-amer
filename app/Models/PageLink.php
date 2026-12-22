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

    /**
     * The short line under the name: the owner's own line, otherwise a standard line for the link type.
     * A WhatsApp chat link also shows its number (read from the wa.me address), like "+961 70 000 000 · Chat with us".
     */
    public function note(): string
    {
        $own = app()->getLocale() === 'ar' ? ($this->note_ar ?: $this->note_en) : ($this->note_en ?: $this->note_ar);
        if ($own) {
            return $own;
        }
        $line = __('page.link_note.'.$this->type);
        if ($this->type === 'whatsapp' && preg_match('~wa\.me/(\d{8,15})~', (string) $this->url, $m)) {
            $n = $m[1];
            // Lebanese numbers read as +961 70 000 000; others stay as one group.
            $shown = str_starts_with($n, '961') && strlen($n) === 11 ? '+961 '.substr($n, 3, 2).' '.substr($n, 5, 3).' '.substr($n, 8) : '+'.$n;

            return $shown.' · '.$line;
        }

        return $line;
    }
}
