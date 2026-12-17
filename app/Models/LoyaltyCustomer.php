<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A loyalty customer of ONE business (A1: registration is per business). PIN stored only as a hash. */
class LoyaltyCustomer extends Model
{
    use BelongsToBusiness;

    public const VISITS_PER_REWARD = 7; // fixed rule — nobody can change it, not even the owner

    protected $guarded = ['*'];

    protected $hidden = ['pin_hash'];

    protected function casts(): array
    {
        return ['pin_is_temporary' => 'boolean', 'locked_until' => 'datetime', 'registered_at' => 'datetime', 'last_visit_at' => 'datetime'];
    }

    public function visits(): HasMany
    {
        return $this->hasMany(LoyaltyVisit::class);
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(LoyaltyReward::class);
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'loyalty_customer_devices')->withPivot('first_seen_at');
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Position in the current cycle: [cycle_no, visits in that cycle (0–6, 7 only right after the reward visit)]. */
    public function progress(): array
    {
        $last = $this->visits()->latest('visited_at')->latest('id')->first();
        if (! $last) {
            return [1, 0];
        }

        return [$last->cycle_no, $last->visit_no];
    }
}
