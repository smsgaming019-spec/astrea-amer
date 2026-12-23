<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One row per business: how strict the loyalty checks are (owner's choice). */
class LoyaltySetting extends Model
{
    use BelongsToBusiness;

    public const STRICTNESS = ['relaxed', 'normal', 'strict'];

    public const DEFAULTS = ['strictness' => 'normal', 'token_ttl_seconds' => 60, 'location_check' => false, 'radius_m' => 150, 'pin_lock_minutes' => 10, 'max_accounts_per_device' => 2];

    protected $primaryKey = 'business_id';

    public $incrementing = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['location_check' => 'boolean', 'latitude' => 'float', 'longitude' => 'float', 'card_design' => 'array'];
    }
}
