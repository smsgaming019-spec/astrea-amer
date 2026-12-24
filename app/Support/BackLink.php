<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Where the small "Back" button leads when this tab has no earlier ASTREA page (opened from a link or in a new
 * tab): the closest screen above this one in the address. resources/js/back.js replaces it with the page the
 * person really came from.
 */
class BackLink
{
    /** The address above this one that is a real screen of the same area, or $home. Null on $home itself. */
    public static function parent(Request $request, string $home): ?string
    {
        $path = trim($request->path(), '/');
        $root = trim((string) parse_url($home, PHP_URL_PATH), '/');
        if ($path === $root) {
            return null;
        }
        while (str_contains($path, '/') && ($path = substr($path, 0, strrpos($path, '/'))) !== $root) {
            if (self::isScreen($path)) {
                return url($path);
            }
        }

        return $home;
    }

    private static function isScreen(string $path): bool
    {
        $request = Request::create('/'.$path);
        // matches() only looks; Router::match() would write this path's values onto the current page's route.
        $route = collect(Route::getRoutes()->getRoutesByMethod()['GET'] ?? [])->first(fn ($r) => $r->matches($request));

        return $route && ! $route->isFallback && str_starts_with($path, explode('/', $route->uri())[0].'/');
    }
}
