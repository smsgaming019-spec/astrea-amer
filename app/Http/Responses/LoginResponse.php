<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/**
 * Role-based redirect after sign-in. "Intended" URLs are ignored so a user is never
 * sent toward an area of another role.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponse
{
    public function toResponse($request)
    {
        $request->session()->forget('url.intended');

        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        return redirect()->to(self::homeFor($request->user()));
    }

    public static function homeFor($user): string
    {
        if ($user->isSuperAdmin()) {
            return route('admin.home');
        }

        return $user->isRenewalOnly() ? route('renewal.show') : route('dashboard.home');
    }
}
