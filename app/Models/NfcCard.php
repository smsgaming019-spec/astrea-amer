<?php

namespace App\Models;

use App\Models\Scopes\BusinessScope;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantViolation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A physical ASTREA card or stand. The chip stores only DOMAIN/t/{uid}; the QR printed on it stores
 * DOMAIN/q/{uid}. Where they lead is decided here, so destinations change without reprogramming.
 *
 * Cards exist before they belong to a business (unassigned stock), so this model cannot use
 * BelongsToBusiness. It applies the same fail-closed scope, and only the platform (Super Admin)
 * may create cards or move them between businesses.
 */
class NfcCard extends Model
{
    public const PURPOSES = ['main_page', 'loyalty', 'business_card'];

    public const CHIPS = ['ntag213', 'ntag215', 'ntag424'];

    public const COLORS = ['black', 'white'];

    public const FORMS = ['card', 'stand'];

    public const STATUSES = ['unassigned', 'active', 'inactive', 'lost'];

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::addGlobalScope(new BusinessScope);

        static::creating(function () {
            if (! app(TenantContext::class)->isPlatform()) {
                throw new TenantViolation('Only the platform creates cards.');
            }
        });

        static::updating(function (NfcCard $card) {
            if ($card->isDirty('business_id') && ! app(TenantContext::class)->isPlatform()) {
                throw new TenantViolation('Cannot move a card to another business.');
            }
        });
    }

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'last_chip_counter' => 'integer', 'is_website_link' => 'boolean', 'is_business_card_link' => 'boolean'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function tapUrl(): string
    {
        return route('track.nfc', $this->uid);
    }

    public function printedQrUrl(): string
    {
        return route('track.qr', $this->uid);
    }
}
