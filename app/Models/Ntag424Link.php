<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** The loyalty address of a business for NTAG 424 DNA chips, with the secret keys its chips are programmed with. */
class Ntag424Link extends Model
{
    use BelongsToBusiness;

    protected $table = 'ntag424_links';

    protected $guarded = ['*'];

    protected $hidden = ['keys'];

    protected function casts(): array
    {
        return ['keys' => 'encrypted:array'];
    }

    public function url(): string
    {
        return route('track.ntag424', $this->code);
    }

    /** What is written on the chip: the chip itself replaces the zeros with a new signed value on every tap. */
    public function template(): string
    {
        return $this->url().'?d='.str_repeat('0', 32).'&m='.str_repeat('0', 16);
    }
}
