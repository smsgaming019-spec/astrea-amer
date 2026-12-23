<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/**
 * Role-based redirect after sign-in. "Intended" URLs are ignored so a user is never
 * sent toward an area of another role. One exception: opening the staff phone page (/staff) signed out
 * returns there, for owners and staff who may use it.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponse
{
    public function toResponse($request)
    {
        $intended = parse_url((string) $request->session()->pull('url.intended'), PHP_URL_PATH);

        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $user = $request->user();
        if ($intended === '/staff' && ! $user->isSuperAdmin() && ! $user->isRenewalOnly() && $user->hasBusinessPermission('redemptions.redeem')) {
            return redirect()->route('staff.home');
        }

        return redirect()->to(self::homeFor($user));
    }

    public static function homeFor($user): string
    {
        if ($user->isSuperAdmin()) {
            return route('admin.home');
        }

        return $user->isRenewalOnly() ? route('renewal.show') : route('dashboard.home');
    }
}
