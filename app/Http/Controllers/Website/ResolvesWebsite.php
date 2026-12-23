<?php

namespace App\Http\Controllers\Website;

use App\Models\Business;
use Illuminate\Http\Request;

/** Which business the website screens work on: any (Super Admin URL) or the signed-in user's own. Needs $this->tenant. */
trait ResolvesWebsite
{
    /** @return array{0: Business, 1: bool} */
    private function context(Request $request): array
    {
        // Admin URLs carry /admin/websites/{business}; the admin route group already requires the Super Admin
        // role and 2FA, and this check repeats it so the controller is never reachable for anyone else.
        $bound = $request->route('business');
        if ($bound !== null) {
            abort_unless($request->user()->isSuperAdmin(), 403);
            $business = $bound instanceof Business ? $bound : $this->tenant->asPlatform(fn () => Business::find((int) $bound));
            abort_unless($business, 404);

            return [$business, true];
        }

        return [$request->user()->business()->firstOrFail(), false];
    }

    private function route(Business $business, bool $admin, string $name, array $params = []): string
    {
        return $admin ? route('admin.websites.'.$name, ['business' => $business] + $params) : route('dashboard.website.'.$name, $params);
    }
}
