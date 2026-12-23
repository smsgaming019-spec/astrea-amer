<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One physical NTAG 424 DNA chip that has tapped, and the highest counter seen from it. */
class Ntag424Chip extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $table = 'ntag424_chips';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['last_counter' => 'integer', 'first_tap_at' => 'datetime', 'last_tap_at' => 'datetime'];
    }
}
