<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BusinessRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Enums\Role;
use App\Models\ActivationRequest;
use App\Models\AuditLog;
use App\Models\BusinessFeature;
use App\Models\NfcCard;
use App\Models\Page;
use App\Models\QrCode;
use App\Models\User;
use App\Support\AdminAttention;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Services\BusinessService;
use App\Services\EntitlementService;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function __construct(private BusinessService $service)
    {
    }

    /**
     * Find a business fast: by name (EN/AR), owner or staff email, or slug. Filters: business status,
     * subscription state and enabled bundle. Read-only; customer URLs are never touched here.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');
        $sub = $request->query('sub');
        $bundleId = (int) $request->query('bundle') ?: null;
        $bundles = Bundle::with('features')->orderBy('sort')->get();
        $filterBundle = $bundleId ? $bundles->firstWhere('id', $bundleId) : null;
        $like = '%'.addcslashes($q, '%_\\').'%';

        $openSubs = fn (array $statuses) => Subscription::select('business_id')->whereIn('status', $statuses);

        $businesses = Business::query()
            ->where('is_demo', false)
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('slug', 'like', $like)
                ->orWhereIn('id', User::select('business_id')->whereNotNull('business_id')->where('email', 'like', $like))))
            ->when(in_array($status, ['active', 'suspended', 'archived'], true), fn ($b) => $b->where('status', $status))
            ->when($sub === 'active', fn ($b) => $b->whereIn('id', $openSubs(['active'])->whereNull('bundle_id')))
            ->when($sub === 'grace', fn ($b) => $b->whereIn('id', $openSubs(['grace'])))
            ->when($sub === 'expiring', fn ($b) => $b->whereIn('id', $openSubs(['active'])->whereNotNull('expires_at')->whereBetween('expires_at', [now(), now()->addDays(AdminAttention::RENEWAL_DAYS)])))
            ->when($sub === 'none', fn ($b) => $b->whereNotIn('id', $openSubs(['active', 'grace', 'scheduled'])->whereNull('bundle_id')))
            ->when($filterBundle, fn ($b) => $b->whereIn('id', BusinessFeature::withoutGlobalScopes()->select('business_id')
                ->whereIn('feature_id', $filterBundle->features->pluck('id'))->whereIn('status', ['active', 'grace'])))
            ->withCount('users')
            ->orderBy('name_en')
            ->paginate(25)->withQueryString();

        $ids = $businesses->pluck('id');

        return view('admin.businesses.index', [
            'businesses' => $businesses,
            'q' => $q, 'status' => $status, 'sub' => $sub, 'bundleId' => $filterBundle?->id,
            'bundles' => $bundles,
            'owners' => User::whereIn('business_id', $ids)->where('role', Role::Owner->value)->orderBy('id')->get()->groupBy('business_id'),
            'basePlans' => Subscription::whereIn('business_id', $ids)->whereNull('bundle_id')->whereIn('status', ['active', 'grace', 'scheduled'])->orderByDesc('expires_at')->get()->unique('business_id')->keyBy('business_id'),
            'enabled' => BusinessFeature::withoutGlobalScopes()->whereIn('business_id', $ids)->whereIn('status', ['active', 'grace'])->get()->groupBy('business_id')
                ->map(fn ($rows) => $bundles->filter(fn ($bd) => $bd->features->pluck('id')->intersect($rows->pluck('feature_id'))->isNotEmpty())->pluck('label')),
        ]);
    }
    public function create()
    {
        return view('admin.businesses.form', ['business' => new Business(['timezone' => 'Asia/Beirut', 'default_locale' => 'en', 'currency' => 'USD'])]);
    }

    public function store(BusinessRequest $request)
    {
        $business = $this->service->create($request->validated(), $request->user());

        return redirect()->route('admin.businesses.show', $business)->with('success', __('admin.business_created'));
    }

    /** One page per business: people, public page and draft, NFC/QR, bundles, billing, activity. */
    public function show(Business $business, EntitlementService $entitlements)
    {
        $activity = AuditLog::where('business_id', $business->id)->latest('id')->limit(12)->get();

        return view('admin.businesses.show', [
            'business' => $business,
            'publicUrl' => route('page.show', $business->slug),
            'page' => Page::with(['draft', 'published'])->where('business_id', $business->id)->first(),
            'users' => $business->users()->orderBy('role')->orderBy('name')->get(),
            'bundles' => Bundle::with('features')->orderBy('sort')->get(),
            'bundleStatus' => $entitlements->bundleStatuses($business),
            'subscriptions' => Subscription::where('business_id', $business->id)->latest('id')->get(),
            'invoices' => Invoice::where('business_id', $business->id)->latest('id')->limit(10)->get(),
            'requests' => ActivationRequest::where('business_id', $business->id)->latest('id')->limit(10)->get(),
            'cards' => NfcCard::where('business_id', $business->id)->orderBy('id')->get(),
            'qrCodes' => QrCode::where('business_id', $business->id)->orderBy('id')->get(),
            'activity' => $activity,
            'actors' => User::withTrashed()->whereIn('id', $activity->pluck('actor_user_id')->filter()->unique())->pluck('name', 'id'),
        ]);
    }
    public function edit(Business $business)
    {
        return view('admin.businesses.form', compact('business'));
    }

    public function update(BusinessRequest $request, Business $business)
    {
        $this->service->update($business, $request->validated(), $request->user());

        return redirect()->route('admin.businesses.show', $business)->with('success', __('admin.saved'));
    }

    public function suspend(ReasonRequest $request, Business $business)
    {
        $this->service->changeStatus($business, BusinessStatus::Suspended, $request->user(), $request->validated('reason'));

        return back()->with('success', __('admin.business_suspended'));
    }

    public function reactivate(Request $request, Business $business)
    {
        $this->service->changeStatus($business, BusinessStatus::Active, $request->user());

        return back()->with('success', __('admin.business_reactivated'));
    }

    public function archive(ReasonRequest $request, Business $business)
    {
        $this->service->changeStatus($business, BusinessStatus::Archived, $request->user(), $request->validated('reason'));

        return back()->with('success', __('admin.business_archived'));
    }
}
