<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the tenant for business users. Super Admin gets platform mode only on /admin routes
 * (see EnsureRole); everywhere else a missing tenant means no tenant data (fail closed).
 */
class SetTenantContext
{
    public function __construct(private TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenant->clear();
        $user = $request->user();

        if ($user && $user->role?->isBusinessRole() && $user->business_id) {
            $this->tenant->setBusiness((int) $user->business_id);
        }

        return $next($request);
    }

    public function terminate(): void
    {
        $this->tenant->clear();
    }
}
