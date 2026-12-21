<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Http\Requests\Admin\SubscriptionRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Price;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $service)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $filter = $request->query('filter');

        $subs = Subscription::query()
            ->when(in_array($status, ['scheduled', 'active', 'grace', 'expired', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->when($filter === 'expiring', fn ($q) => $q->where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now()->addDays(7)))
            ->when($request->integer('business'), fn ($q, $id) => $q->where('business_id', $id))
            ->orderByRaw("FIELD(status, 'grace', 'active', 'scheduled', 'expired', 'cancelled')")
            ->orderBy('expires_at')
            ->paginate(25)->withQueryString();

        return view('admin.subscriptions.index', [
            'subs' => $subs, 'status' => $status, 'filter' => $filter,
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.subscriptions.create', [
            'businesses' => Business::where('is_demo', false)->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency', 'timezone']),
            'bundles' => Bundle::whereNotNull('tier')->where('is_active', true)->orderBy('tier')->get(),
            'prices' => Price::whereNull('active_to')->whereIn('bundle_id', Bundle::whereNotNull('tier')->select('id'))->get(),
            'selectedBusiness' => $request->integer('business') ?: null,
            'selectedBundle' => $request->integer('bundle') ?: null,
        ]);
    }

    public function store(SubscriptionRequest $request)
    {
        $business = Business::findOrFail($request->validated('business_id'));
        $bundle = $request->validated('bundle_id') ? Bundle::findOrFail($request->validated('bundle_id')) : null;

        $priceId = $request->validated('price_id');
        if ($priceId && Price::find($priceId)?->bundle_id !== $bundle?->id) {
            throw ValidationException::withMessages(['price_id' => __('admin.price_mismatch')]);
        }

        $sub = $this->service->create($business, $bundle, $request->subscriptionData($business), $request->user());

        return redirect()->route('admin.subscriptions.show', $sub)->with('success', __('admin.subscription_created'));
    }

    public function show(Subscription $subscription)
    {
        return view('admin.subscriptions.show', [
            'sub' => $subscription,
            'business' => Business::withTrashed()->findOrFail($subscription->business_id),
            'bundle' => $subscription->bundle_id ? Bundle::with('features')->find($subscription->bundle_id) : null,
            'invoices' => Invoice::where('subscription_id', $subscription->id)->latest('id')->get(),
            'daysLeft' => SubscriptionService::daysLeft($subscription),
        ]);
    }

    public function renew(Request $request, Subscription $subscription)
    {
        $data = $request->validate(['expires_at' => ['required', 'date', 'after:today']]);
        $business = Business::withTrashed()->findOrFail($subscription->business_id);

        $this->service->renew($subscription, CarbonImmutable::parse($data['expires_at'], $business->timezone)->endOfDay()->utc(), $request->user());

        return back()->with('success', __('admin.subscription_renewed'));
    }

    public function cancel(ReasonRequest $request, Subscription $subscription)
    {
        $this->service->cancel($subscription, $request->user(), $request->validated('reason'));

        return back()->with('success', __('admin.subscription_cancelled'));
    }
}
