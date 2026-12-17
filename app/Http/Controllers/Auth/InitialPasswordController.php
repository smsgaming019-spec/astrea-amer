<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Services\InitialPasswordService;
use Illuminate\Http\Request;

class InitialPasswordController extends Controller
{
    use PasswordValidationRules;

    public function __construct(private InitialPasswordService $service)
    {
    }

    public function show(string $token)
    {
        $record = $this->service->findValid($token);

        return view('auth.setup-password', [
            'token' => $token,
            'valid' => $record !== null,
            'email' => $record?->user?->email,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $request->validate(['password' => $this->passwordRules()]);

        if (! $this->service->complete($token, $request->string('password'))) {
            return redirect()->route('password.setup', $token)->withErrors(['password' => __('astrea.setup_link_invalid')]);
        }

        return redirect()->route('login')->with('status', __('astrea.password_set'));
    }
}
