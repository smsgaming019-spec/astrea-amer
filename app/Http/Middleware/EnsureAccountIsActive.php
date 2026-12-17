<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out any signed-in user whose account or business was suspended.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->canAccess() && $user->isRenewalOnly()) {
            // Renewal-only owner: nothing is reachable except the renewal page, sign out and language.
            if ($request->routeIs('renewal.*', 'logout', 'locale')) {
                return $next($request);
            }

            return $request->expectsJson()
                ? response()->json(['message' => __('renewal.blocked')], 403)
                : redirect()->route('renewal.show');
        }

        if ($user && ! $user->canAccess()) {
            app(AuditLogger::class)->log('auth.forced_logout_suspended', $user, actor: $user);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth.suspended')]);
        }

        return $next($request);
    }
}
