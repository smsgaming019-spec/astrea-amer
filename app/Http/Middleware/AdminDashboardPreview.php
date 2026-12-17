<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AdminPreview;
use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Audited, read-only Super Admin preview of a business dashboard.
 *
 * Only on /dashboard paths, only while the Super Admin's own preview (with a reason) is open and
 * younger than 30 minutes. For that one request the business owner is shown as the user (the
 * session stays the Super Admin's); only GET/HEAD is allowed, and the whole request runs inside a
 * database transaction that is always rolled back, so nothing can be changed.
 */
class AdminDashboardPreview
{
    public const SESSION_KEY = 'admin_dashboard_preview';

    public const MINUTES = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $state = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        $admin = $request->user();

        if (! $state || ! $admin || ! $request->is('dashboard', 'dashboard/*')) {
            return $next($request);
        }

        $preview = AdminPreview::query()->find($state['id'] ?? 0);
        $valid = $admin->isSuperAdmin() && $admin->hasConfirmedTwoFactor()
            && $preview && $preview->kind === 'dashboard' && $preview->admin_user_id === $admin->id
            && $preview->ended_at === null && $preview->started_at->gt(now()->subMinutes(self::MINUTES));

        $owner = $valid ? self::ownerOf($preview->business_id) : null;

        if (! $owner || ! $owner->canAccess()) {
            self::end($request, $preview, $admin, 'expired');

            return redirect()->route($preview ? 'admin.businesses.show' : 'admin.home', $preview ? [$preview->business_id] : [])
                ->with('error', __('admin.dashboard_preview_ended'));
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return redirect()->back(fallback: route('dashboard.home'))->with('preview_blocked', __('admin.dashboard_preview_readonly'));
        }

        // Shown as the owner for this request only; nothing is written to the session.
        Auth::guard('web')->setUser($owner);
        $request->setUserResolver(fn () => $owner);
        view()->share('adminPreview', [
            'admin' => $admin->name,
            'ends' => $preview->started_at->copy()->addMinutes(self::MINUTES),
        ]);

        $level = DB::transactionLevel();
        DB::beginTransaction();
        try {
            return $next($request);
        } finally {
            DB::rollBack($level);
            // Hand the request back to the Super Admin (terminating middleware, long-lived workers).
            Auth::guard('web')->setUser($admin);
            $request->setUserResolver(fn () => $admin);
        }
    }

    public static function ownerOf(int $businessId): ?User
    {
        return User::query()->where('business_id', $businessId)->where('role', Role::Owner->value)
            ->orderByRaw('status = ? desc', [AccountStatus::Active->value])->orderBy('id')->first();
    }

    public static function end(Request $request, ?AdminPreview $preview, ?User $admin, string $why = 'ended'): void
    {
        $request->session()->forget(self::SESSION_KEY);
        if ($preview && $preview->ended_at === null) {
            $preview->forceFill(['ended_at' => now()])->save();
            app(AuditLogger::class)->log('admin.dashboard_preview_ended', $preview, after: ['why' => $why], actor: $admin, businessId: $preview->business_id);
        }
    }
}
