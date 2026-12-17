<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(
        string $action,
        ?Model $subject = null,
        array $before = [],
        array $after = [],
        ?User $actor = null,
        ?int $businessId = null,
    ): AuditLog {
        $actor ??= auth()->user();
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'actor_user_id' => $actor?->getKey(),
            'actor_role' => $actor?->role?->value ?? (app()->runningInConsole() ? 'system' : null),
            'business_id' => $businessId ?? $subject?->getAttribute('business_id') ?? $actor?->business_id,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'before' => $before ?: null,
            'after' => $after ?: null,
            'ip_hash' => $request?->ip() ? self::hash($request->ip()) : null,
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    public static function hash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
