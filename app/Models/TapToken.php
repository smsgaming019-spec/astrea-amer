<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** Temporary, single-use proof of one loyalty tap. Only the hash of the token is stored. */
class TapToken extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['signed_tap' => 'boolean', 'signals' => 'array', 'issued_at' => 'datetime', 'expires_at' => 'datetime', 'claimed_at' => 'datetime', 'used_at' => 'datetime'];
    }
}
