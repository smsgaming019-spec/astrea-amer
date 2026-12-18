<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Price;
use App\Models\User;
use App\Services\ActivationService;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bundles as the owner sees them: Enabled or Locked, what is inside, the price, and the next step —
 * Manage (enabled, and this user may open it), Try demo (sample data in an isolated frame), or
 * Request activation (owner only). The business can never unlock anything itself.
 */
class BundleController extends Controller
{
    /** Where "Manage" leads for each bundle: the first section this user may open. [route, feature, permission] */
    private const MANAGE = [
        'loyalty' => [
            ['dashboard.loyalty.index', 'loyalty_card', null],
        ],
        'marketing' => [
            ['dashboard.marketing.offers', 'offers', 'offers.manage'],
            ['dashboard.marketing.events', 'events', 'offers.manage'],
            ['dashboard.marketing.campaigns', 'campaigns', 'campaigns.manage'],
        ],
        'engagement' => [
            ['dashboard.engagement.reviews', 'google_review', 'page.edit'],
            ['dashboard.engagement.survey', 'survey', 'survey.view'],
            ['dashboard.engagement.draw', 'monthly_draw', 'draw.manage'],
        ],
    ];

    /** Bundles that have a sample-data demo on the website. */
    public const DEMOS = ['loyalty', 'marketing', 'engagement'];

    public function index(Request $request, EntitlementService $entitlements): View
    {
        $user = $request->user();
        $business = $user->business()->first();
        $statuses = $entitlements->bundleStatuses($business);
        $bundles = Bundle::with('features')->orderBy('sort')->get()
            ->filter(fn (Bundle $b) => $b->is_active || ($statuses[$b->id] ?? 'locked') !== 'locked');

        return view('dashboard.bundles', [
            'business' => $business,
            'bundles' => $bundles,
            'statuses' => $statuses,
            'manage' => $bundles->mapWithKeys(fn (Bundle $b) => [$b->id => $this->manageRoute($b, $business, $user, $entitlements)]),
            'prices' => Price::whereNotNull('bundle_id')->whereNull('active_to')->get()->groupBy('bundle_id'),
            'pending' => ActivationRequest::where('status', 'pending')->get()->keyBy('bundle_id'),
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

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:1000'],
            'payment_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);
        $activations->request($business, $bundle, $request->user(), $data['message'] ?? null, [
            'amount' => isset($data['payment_amount']) ? round((float) $data['payment_amount'], 2) : null,
            'reference' => filled($data['payment_reference'] ?? null) ? trim($data['payment_reference']) : null,
        ]);

        return back()->with('success', __('owner.request_sent', ['bundle' => $bundle->label]));
    }

    private function manageRoute(Bundle $bundle, Business $business, User $user, EntitlementService $entitlements): ?string
    {
        foreach (self::MANAGE[$bundle->key] ?? [] as [$route, $feature, $permission]) {
            if ($entitlements->isEnabled($business, $feature) && ($permission === null || $user->isOwner() || $user->hasBusinessPermission($permission))) {
                return route($route);
            }
        }

        return null;
    }
}
