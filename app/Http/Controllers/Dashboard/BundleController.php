<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Price;
use App\Services\ActivationService;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bundles as the owner sees them: unlocked or locked, what is inside, the price, and a button
 * that asks ASTREA to unlock. The business can never unlock anything itself.
 */
class BundleController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): View
    {
        $business = $request->user()->business()->first();
        $statuses = $entitlements->bundleStatuses($business);

        return view('dashboard.bundles', [
            'business' => $business,
            'bundles' => Bundle::with('features')->orderBy('sort')->get()
                ->filter(fn (Bundle $b) => $b->is_active || ($statuses[$b->id] ?? 'locked') !== 'locked'),
            'statuses' => $statuses,
            'prices' => Price::whereNotNull('bundle_id')->whereNull('active_to')->get()->groupBy('bundle_id'),
            'pending' => ActivationRequest::where('status', 'pending')->pluck('created_at', 'bundle_id'),
            'lastRejected' => ActivationRequest::where('status', 'rejected')->latest('decided_at')->get()->unique('bundle_id')->keyBy('bundle_id'),
        ]);
    }

    public function request(Request $request, Bundle $bundle, ActivationService $activations, EntitlementService $entitlements): RedirectResponse
    {
        $business = $request->user()->business()->first();
        abort_unless($bundle->is_active, 404);

        if (($entitlements->bundleStatuses($business)[$bundle->id] ?? 'locked') === 'active') {
            return back()->with('error', __('owner.bundle_already_active'));
        }

        $data = $request->validate(['message' => ['nullable', 'string', 'max:1000']]);
        $activations->request($business, $bundle, $request->user(), $data['message'] ?? null);

        return back()->with('success', __('owner.request_sent', ['bundle' => $bundle->label]));
    }
}
