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
            'prices' => Price::where('bundle_id', $activationRequest->bundle_id)->whereNull('active_to')->get(),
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
}
