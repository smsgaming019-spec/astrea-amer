<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Owner always passes; staff need the named permission. Usage: ->middleware('permission:page.edit').
 * The string "owner" means owners only.
 */
class EnsureBusinessPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        $allowed = $permission === 'owner' ? $user?->isOwner() : $user?->hasBusinessPermission($permission);
        abort_unless($allowed, 403);

        return $next($request);
    }
}
