<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin must have confirmed two-factor authentication before using admin areas.
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuperAdmin() && ! $user->hasConfirmedTwoFactor()) {
            return redirect()->route('account.security')
                ->with('status', __('astrea.two_factor_required'));
        }

        return $next($request);
    }
}
