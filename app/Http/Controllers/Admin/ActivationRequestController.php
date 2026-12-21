<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Http\Requests\Admin\SubscriptionRequest;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Price;
use App\Models\User;
use App\Services\ActivationService;
use Illuminate\Http\Request;

class ActivationRequestController extends Controller
{
    public function __construct(private ActivationService $service)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $requests = ActivationRequest::query()
            ->when(in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
        ]);
    }

    public function show(ActivationRequest $activationRequest)
    {
        return view('admin.requests.show', [
            'req' => $activationRequest,
            'business' => Business::withTrashed()->findOrFail($activationRequest->business_id),
            'bundle' => $activationRequest->bundle_id ? Bundle::findOrFail($activationRequest->bundle_id) : null,
            'prices' => $prices = Price::where('bundle_id', $activationRequest->bundle_id)->whereNull('active_to')->get(),
            'current' => $activationRequest->current_bundle_id ? Bundle::find($activationRequest->current_bundle_id) : null,
            'defaults' => $this->defaults($activationRequest, $prices),
            'requester' => $activationRequest->requested_by ? User::withTrashed()->find($activationRequest->requested_by) : null,
            'decider' => $activationRequest->decided_by ? User::withTrashed()->find($activationRequest->decided_by) : null,
            'verifier' => $activationRequest->payment_verified_by ? User::withTrashed()->find($activationRequest->payment_verified_by) : null,
            // Who is affected by approving: the business's active owners, who are notified.
            'owners' => User::where('business_id', $activationRequest->business_id)->where('role', \App\Enums\Role::Owner->value)->where('status', 'active')->get(),
        ]);
    }

    public function approve(SubscriptionRequest $request, ActivationRequest $activationRequest)
    {
        $business = Business::findOrFail($activationRequest->business_id);
        // Retired bundles (before plans) are no longer sold: such a request can only be rejected.
        if ($activationRequest->bundle_id && ! Bundle::find($activationRequest->bundle_id)?->isPlan()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => __('admin.retired_bundle_request')]);
        }
        $priceId = $request->validated('price_id');
        if ($priceId && Price::find($priceId)?->bundle_id !== $activationRequest->bundle_id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['price_id' => __('admin.price_mismatch')]);
        }

        $sub = $this->service->approve($activationRequest, $request->subscriptionData($business), $request->user(), $request->validated('decision_note'));

        return redirect()->route('admin.subscriptions.show', $sub)->with('success', __('admin.request_approved'));
    }

    /** Records that the owner's payment arrived. Enables nothing; approval stays a separate step. */
    public function verifyPayment(Request $request, ActivationRequest $activationRequest)
    {
        $this->service->verifyPayment($activationRequest, $request->user());

        return redirect()->route('admin.requests.show', $activationRequest)->with('success', __('admin.payment_verified_done'));
    }

    public function reject(ReasonRequest $request, ActivationRequest $activationRequest)
    {
        $this->service->reject($activationRequest, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.requests.index')->with('success', __('admin.request_rejected'));
    }

    /** The receipt the owner uploaded. Private file, Super Admin only, shown inline but never as HTML. */
    public function receipt(ActivationRequest $activationRequest)
    {
        abort_unless($activationRequest->receipt_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($activationRequest->receipt_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($activationRequest->receipt_path, 'receipt-'.$activationRequest->id.'.'.pathinfo($activationRequest->receipt_path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /** Approval form starts from what was asked: the plan price of the chosen period, from today. */
    private function defaults(ActivationRequest $r, $prices): array
    {
        $months = \App\Support\PlanCatalog::PERIODS[$r->period] ?? null;
        $tz = Business::withTrashed()->find($r->business_id)?->timezone ?? config('app.timezone');

        return [
            'price_id' => $prices->firstWhere('period', $r->period)?->id,
            'period' => $r->period ?? 'monthly',
            'expires_at' => $months ? now($tz)->addMonthsNoOverflow($months)->subDay()->toDateString() : null,
        ];
    }
}
