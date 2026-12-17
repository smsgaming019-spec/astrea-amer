<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** A stand-alone QR code of one business (poster, table card, receipt…). Scans go to DOMAIN/q/{code}. */
class QrCode extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    public function url(): string
    {
        return route('track.qr', $this->code);
    }
}
