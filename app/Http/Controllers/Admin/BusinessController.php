<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BusinessRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\ActivationRequest;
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

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $businesses = Business::query()
            ->where('is_demo', false)
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name_en', 'like', "%$q%")->orWhere('name_ar', 'like', "%$q%")->orWhere('slug', 'like', "%$q%")))
            ->when(in_array($status, ['active', 'suspended', 'archived'], true), fn ($b) => $b->where('status', $status))
            ->withCount('users')
            ->orderBy('name_en')
            ->paginate(25)->withQueryString();

        return view('admin.businesses.index', compact('businesses', 'q', 'status'));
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

    public function show(Business $business, EntitlementService $entitlements)
    {
        return view('admin.businesses.show', [
            'business' => $business,
            'users' => $business->users()->orderBy('role')->orderBy('name')->get(),
            'bundles' => Bundle::with('features')->orderBy('sort')->get(),
            'bundleStatus' => $entitlements->bundleStatuses($business),
            'subscriptions' => Subscription::where('business_id', $business->id)->latest('id')->get(),
            'invoices' => Invoice::where('business_id', $business->id)->latest('id')->limit(10)->get(),
            'requests' => ActivationRequest::where('business_id', $business->id)->latest('id')->limit(10)->get(),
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
