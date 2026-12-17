<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && in_array($user->role?->value, $roles, true), 403);

        if ($user->isSuperAdmin() && $roles === ['super_admin']) {
            app(TenantContext::class)->enablePlatformMode();
        }

        return $next($request);
    }
}
