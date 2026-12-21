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
            'ended' => $this->ended(),
            'pending' => ActivationRequest::where('status', 'pending')->latest('id')->first(),
        ]);
    }

    public function store(Request $request, ActivationService $activations): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isRenewalOnly(), 403);

        $data = $request->validate(['message' => ['nullable', 'string', 'max:1000']]);
        // Renew the plan that ended (or the old base plan). Same plan, its own period; ASTREA confirms the price.
        $ended = $this->ended();
        $plan = $ended?->bundle_id ? \App\Models\Bundle::whereKey($ended->bundle_id)->whereNotNull('tier')->first() : null;
        $period = in_array($ended?->period, array_keys(\App\Support\PlanCatalog::PERIODS), true) ? $ended->period : 'monthly';
        $activations->request($user->business()->first(), $plan, $user, $data['message'] ?? null, [], $plan ? $period : null);

        return redirect()->route('renewal.show')->with('status', __('renewal.sent'));
    }

    /** The base plan or plan whose end suspended the business. */
    private function ended(): ?Subscription
    {
        return Subscription::where('status', 'expired')
            ->where(fn ($q) => $q->whereNull('bundle_id')->orWhereIn('bundle_id', \App\Models\Bundle::whereNotNull('tier')->select('id')))
            ->latest('expires_at')->first();
    }
}
