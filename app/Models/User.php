<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\BusinessStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /** Mass assignment is limited; role, status and business are set explicitly by services. */
    protected $fillable = ['name', 'email', 'locale'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => AccountStatus::class,
            'suspended_at' => 'datetime',
            'must_set_password' => 'boolean',
            'password_set_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::Staff;
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Whether this account may use the system right now (account and its business active).
     */
    /**
     * Owner decision 2026-12-17: the owner of a business suspended only because its base plan ended
     * may sign in, but sees nothing except the renewal page. Staff, manual suspensions and
     * suspended accounts stay fully blocked.
     */
    public function isRenewalOnly(): bool
    {
        if ($this->status !== AccountStatus::Active || $this->role !== Role::Owner) {
            return false;
        }

        $business = $this->business()->first();

        return $business !== null
            && ! $business->trashed()
            && $business->status === BusinessStatus::Suspended
            && $business->suspension_cause === 'base_plan_expired';
    }

    public function canAccess(): bool
    {
        if ($this->status !== AccountStatus::Active) {
            return false;
        }

        if ($this->role?->isBusinessRole()) {
            // Always read the current status, never a cached relation.
            $business = $this->business()->first();

            return $business !== null
                && $business->status === BusinessStatus::Active
                && ! $business->trashed();
        }

        return $this->isSuperAdmin();
    }

    /**
     * Business-level permission. Owners have all permissions of their own business.
     */
    public function hasBusinessPermission(string $key): bool
    {
        return match ($this->role) {
            Role::Owner => true,
            Role::Staff => $this->permissions->contains('key', $key),
            default => false,
        };
    }

    public function belongsToBusiness(?int $businessId): bool
    {
        return $businessId !== null
            && $this->role?->isBusinessRole()
            && (int) $this->business_id === (int) $businessId;
    }
}
