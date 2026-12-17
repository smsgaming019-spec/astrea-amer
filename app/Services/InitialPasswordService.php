<?php

namespace App\Services;

use App\Models\InitialPasswordToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One-time links for setting a first password. Tokens are stored hashed and work once.
 */
class InitialPasswordService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /** Returns the plain setup URL. Only shown once, never stored. */
    public function issue(User $user, ?int $ttlMinutes = null): string
    {
        $ttlMinutes ??= $user->isSuperAdmin()
            ? config('astrea.initial_password_ttl.super_admin')
            : config('astrea.initial_password_ttl.default');

        $plain = Str::random(64);

        DB::transaction(function () use ($user, $plain, $ttlMinutes) {
            InitialPasswordToken::where('user_id', $user->id)->whereNull('used_at')->delete();
            InitialPasswordToken::create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $plain),
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]);
        });

        return route('password.setup', ['token' => $plain]);
    }

    public function findValid(string $plain): ?InitialPasswordToken
    {
        return InitialPasswordToken::where('token_hash', hash('sha256', $plain))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /** Atomically consumes the token and sets the password. Returns false if the token is invalid or already used. */
    public function complete(string $plain, string $password): bool
    {
        return DB::transaction(function () use ($plain, $password) {
            $token = InitialPasswordToken::where('token_hash', hash('sha256', $plain))
                ->lockForUpdate()
                ->first();

            if (! $token || $token->used_at !== null || $token->expires_at->isPast()) {
                return false;
            }

            $token->forceFill(['used_at' => now()])->save();

            $user = $token->user;
            $user->forceFill([
                'password' => Hash::make($password),
                'must_set_password' => false,
                'password_set_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            $this->audit->log('auth.initial_password_set', $user, actor: $user);

            return true;
        });
    }
}
