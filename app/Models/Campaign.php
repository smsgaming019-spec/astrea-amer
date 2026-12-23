<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A campaign ties offers, events and a theme to dates. It is an overlay: it never changes the page's own
 * settings, so pausing or cancelling it removes only its own effect. Items in a campaign are shown only
 * while that campaign is live.
 */
class Campaign extends Model
{
    use BelongsToBusiness;

    /** Stored states; scheduled / live / completed are computed from the dates. */
    public const STATUSES = ['draft', 'active', 'paused', 'cancelled'];

    /** What the campaign is for. A label for the owner; it changes nothing on the page by itself. */
    public const KINDS = ['black_friday', 'christmas', 'new_year', 'ramadan', 'valentines', 'halloween', 'anniversary', 'custom'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'activated_at' => 'datetime', 'paused_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CampaignItem::class);
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /** draft | scheduled | live | paused | cancelled | completed */
    public function state(?\DateTimeInterface $at = null): string
    {
        $at ??= now();
        if (in_array($this->status, ['draft', 'cancelled'], true)) {
            return $this->status;
        }
        if ($this->ends_at <= $at) {
            return 'completed';
        }
        if ($this->status === 'paused') {
            return 'paused';
        }

        return $this->starts_at > $at ? 'scheduled' : 'live';
    }

    public function itemIds(string $type): array
    {
        return $this->items->where('item_type', $type)->pluck('item_id')->map(fn ($id) => (int) $id)->all();
    }
}
