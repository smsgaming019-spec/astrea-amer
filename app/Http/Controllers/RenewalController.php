<?php

namespace App\Http\Controllers;

use App\Http\Responses\LoginResponse;
use App\Models\ActivationRequest;
use App\Models\Subscription;
use App\Services\ActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The only page an owner can open while the business is suspended because its base plan ended.
 * Payment happens outside ASTREA; the owner sends a renewal request, the Super Admin confirms it.
 */
class RenewalController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isRenewalOnly()) {
            return redirect()->to(LoginResponse::homeFor($user));
        }

        // Tenant scope is set to the owner's business by SetTenantContext.
        return view('renewal.show', [
            'business' => $user->business()->first(),
            'ended' => Subscription::whereNull('bundle_id')->where('status', 'expired')->latest('expires_at')->first(),
            'pending' => ActivationRequest::whereNull('bundle_id')->where('status', 'pending')->latest('id')->first(),
        ]);
    }

    public function store(Request $request, ActivationService $activations): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isRenewalOnly(), 403);

        $data = $request->validate(['message' => ['nullable', 'string', 'max:1000']]);
        $activations->request($user->business()->first(), null, $user, $data['message'] ?? null);

        return redirect()->route('renewal.show')->with('status', __('renewal.sent'));
    }
}
