<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** A stand-alone QR code of one business (poster, table card, receipt…). Scans go to DOMAIN/q/{code}. */
class QrCode extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    /** Its label, or what it is for. */
    public function title(): string
    {
        return $this->label ?: ($this->purpose === 'main_page' ? __('nfc.owner.main_qr') : __('nfc.purpose.'.$this->purpose));
    }

    public function url(): string
    {
        return route('track.qr', $this->code);
    }
}
