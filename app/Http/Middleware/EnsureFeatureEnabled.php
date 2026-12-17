<?php

namespace App\Http\Middleware;

use App\Services\EntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side bundle lock: `feature:loyalty_card`. Used by business routes in later phases.
 */
class EnsureFeatureEnabled
{
    public function __construct(private EntitlementService $entitlements)
    {
    }

    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        $user = $request->user();

        abort_unless($user && $user->business_id && $this->entitlements->isEnabled($user->business_id, $featureKey), 403, __('admin.feature_locked'));

        return $next($request);
    }
}
