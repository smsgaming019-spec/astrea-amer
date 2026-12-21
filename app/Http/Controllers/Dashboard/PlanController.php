<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Price;
use App\Models\Subscription;
use App\Services\ActivationService;
use App\Services\EntitlementService;
use App\Support\PaymentSettings;
use App\Support\PlanCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plans & Features: the business's plan, the three plans side by side, the full comparison and the
 * request to move up. Only the owner can request; only the Super Admin can approve. Access itself is
 * decided on the server by EntitlementService, never by this screen.
 */
class PlanController extends Controller
{
    /** The plan demos on the website, by plan. */
    public const DEMOS = ['growth' => 'marketing', 'premium' => 'loyalty'];

    /** Where each group's tools live: [route, feature, permission]. The first one this user may open wins. */
    private const TOOLS = [
        'presence' => [['dashboard.page.edit', null, 'page.edit']],
        'marketing' => [
            ['dashboard.marketing.offers', 'offers', 'offers.manage'],
            ['dashboard.marketing.events', 'events', 'offers.manage'],
            ['dashboard.marketing.campaigns', 'campaigns', 'campaigns.manage'],
            ['dashboard.engagement.survey', 'survey', 'survey.view'],
        ],
        'loyalty' => [
            ['dashboard.loyalty.index', 'loyalty_card', null],
            ['dashboard.engagement.draw', 'monthly_draw', 'draw.manage'],
        ],
    ];

    public function index(Request $request, EntitlementService $entitlements): View
    {
        $user = $request->user();
        $business = $user->business()->first();
        $current = $entitlements->currentPlan($business);

        return view('dashboard.plans', [
            'business' => $business,
            'plans' => PlanCatalog::plans(),
            'current' => $current,
            'currentSub' => $current ? Subscription::where('bundle_id', $current->id)->whereIn('status', ['active', 'grace'])->latest('id')->first() : null,
            'legacy' => Subscription::whereIn('status', ['scheduled', 'active', 'grace'])->whereNotNull('review_flagged_at')->exists(),
            'prices' => Price::whereIn('bundle_id', PlanCatalog::plans()->pluck('id'))->whereNull('active_to')->get()->groupBy('bundle_id')->map(fn ($p) => $p->keyBy('period')),
            'pending' => ActivationRequest::where('status', 'pending')->latest('id')->first(),
            'history' => ActivationRequest::latest('id')->limit(8)->get(),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
            'tools' => collect(self::TOOLS)->map(fn ($list) => $this->firstTool($list, $business, $user, $entitlements)),
            'payment' => PaymentSettings::get(),
        ]);
    }

    public function request(Request $request, Bundle $bundle, ActivationService $activations): RedirectResponse
    {
        abort_unless($bundle->is_active && $bundle->isPlan(), 404);
        $business = $request->user()->business()->first();
        $payment = PaymentSettings::get();

        $data = $request->validate([
            'period' => ['required', Rule::in(array_keys(PlanCatalog::PERIODS))],
            'message' => ['nullable', 'string', 'max:1000'],
            'payment_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'receipt' => [$payment['receipt_required'] ? 'required' : 'nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        // Private disk, random name, never executed or served directly.
        $path = $request->hasFile('receipt') ? $request->file('receipt')->store('receipts/'.$business->id, 'local') : null;

        try {
            $activations->request($business, $bundle, $request->user(), $data['message'] ?? null, [
                'amount' => isset($data['payment_amount']) ? round((float) $data['payment_amount'], 2) : null,
                'reference' => filled($data['payment_reference'] ?? null) ? trim($data['payment_reference']) : null,
            ], $data['period'], $path);
        } catch (\Throwable $e) {
            if ($path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('dashboard.plans.index')->with('success', __('owner.plan_request_sent', ['plan' => $bundle->label]));
    }

    /** Polled by the open dashboard so an approval shows without signing out. Own business only. */
    public function status(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $business = $request->user()->business()->first();
        $plan = $entitlements->currentPlan($business);
        $last = ActivationRequest::latest('id')->first();

        return response()->json([
            'plan' => $plan?->key,
            'plan_label' => $plan?->label,
            'pending' => $last?->status === 'pending',
            'request_id' => $last?->id,
            'request_status' => $last?->status,
        ])->header('Cache-Control', 'no-store');
    }

    private function firstTool(array $list, $business, $user, EntitlementService $entitlements): ?string
    {
        foreach ($list as [$route, $feature, $permission]) {
            if (($feature === null || $entitlements->isEnabled($business, $feature)) && ($permission === null || $user->isOwner() || $user->hasBusinessPermission($permission))) {
                return route($route);
            }
        }

        return null;
    }
}
