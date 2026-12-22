<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use App\Notifications\AccountSetupLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    public function __construct(private InitialPasswordService $setup, private AuditLogger $audit)
    {
    }

    /**
     * Creates an owner or staff account with no usable password and returns [user, one-time setup URL].
     *
     * @return array{0: User, 1: string}
     */
    public function createBusinessUser(Business $business, Role $role, array $data, User $actor, array $permissionIds = []): array
    {
        abort_unless($role->isBusinessRole(), 422);

        return DB::transaction(function () use ($business, $role, $data, $actor, $permissionIds) {
            $user = new User(['name' => $data['name'], 'email' => strtolower($data['email']), 'locale' => $data['locale'] ?? $business->default_locale]);
            $user->forceFill([
                'business_id' => $business->id,
                'role' => $role,
                'status' => AccountStatus::Active,
                // A password set by the Super Admin (Add New Website) is used as is; otherwise the user sets one via the link.
                'password' => Hash::make($data['password'] ?? Str::random(64)),
                'must_set_password' => empty($data['password']),
            ])->save();

            if ($role === Role::Staff) {
                $user->permissions()->sync($permissionIds);
            }

            $this->audit->log('account.created', $user, after: ['email' => $user->email, 'role' => $role->value, 'permissions' => $permissionIds], actor: $actor, businessId: $business->id);

            // Never log or return the password itself.
            return [$user, empty($data['password']) ? $this->sendSetupLink($user, $actor, false) : null];
        });
    }

    public function update(User $user, array $data, User $actor, ?array $permissionIds = null): User
    {
        $before = $user->only(['name', 'email', 'locale']);
        $user->fill(['name' => $data['name'], 'email' => strtolower($data['email']), 'locale' => $data['locale']])->save();

        $after = $user->only(['name', 'email', 'locale']);
        if ($user->isStaff() && $permissionIds !== null) {
            $before['permissions'] = $user->permissions()->pluck('permissions.id')->all();
            $user->permissions()->sync($permissionIds);
            $after['permissions'] = $permissionIds;
        }

        $this->audit->log('account.updated', $user, before: $before, after: $after, actor: $actor);

        return $user;
    }

    public function suspend(User $user, User $actor, string $reason): void
    {
        abort_if($user->isSuperAdmin(), 403);

        $user->forceFill(['status' => AccountStatus::Suspended, 'suspended_at' => now(), 'suspended_reason' => $reason])->save();
        // End sessions on other devices and invalidate "remember me".
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        $this->audit->log('account.suspended', $user, after: ['reason' => $reason], actor: $actor);
    }

    public function reactivate(User $user, User $actor): void
    {
        $user->forceFill(['status' => AccountStatus::Active, 'suspended_at' => null, 'suspended_reason' => null])->save();
        $this->audit->log('account.reactivated', $user, actor: $actor);
    }

    /** Issues a new one-time link, emails it, and returns it so the Super Admin can also share it directly. */
    public function sendSetupLink(User $user, User $actor, bool $log = true): string
    {
        $url = $this->setup->issue($user);
        $user->notify(new AccountSetupLink($url));

        if ($log) {
            $this->audit->log('account.setup_link_sent', $user, actor: $actor);
        }

        return $url;
    }
}
