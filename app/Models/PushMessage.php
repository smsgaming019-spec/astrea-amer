<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A notification written by the business owner, sent once at its time. */
class PushMessage extends Model
{
    use BelongsToBusiness;

    public const AUDIENCES = ['all', 'regular', 'near'];

    /** key => CSS font family (resources/css/push.css) */
    public const FONTS = ['clean' => "'IBM Plex Sans Arabic'", 'soft' => "'Tajawal'", 'classic' => "'Amiri'", 'poster' => "'Lalezar'"];

    /** none: words only; design: the words drawn in the chosen font and colours; photo: an uploaded picture. */
    public const PICTURES = ['design', 'photo', 'none'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['look' => 'array', 'send_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PushDelivery::class);
    }
}
