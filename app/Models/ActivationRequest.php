<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivationRequest extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = ['bundle_id', 'current_bundle_id', 'period', 'quoted_amount', 'quoted_currency', 'message', 'payment_amount', 'payment_currency', 'payment_reference', 'receipt_path'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'payment_verified_at' => 'datetime', 'payment_amount' => 'decimal:2', 'quoted_amount' => 'decimal:2'];
    }

    /** The owner told ASTREA they paid (amount or reference given). A claim only. */
    public function paymentReported(): bool
    {
        return $this->payment_amount !== null || filled($this->payment_reference);
    }

    public function paymentVerified(): bool
    {
        return $this->payment_verified_at !== null;
    }
}
