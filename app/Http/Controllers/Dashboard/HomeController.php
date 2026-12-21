<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Subscription;
use App\Services\EntitlementService;
use App\Support\Onboarding;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, Onboarding $onboarding, EntitlementService $entitlements): View
    {
        $user = $request->user();
        $business = $user->business()->first();

        // Current plan and when it renews (unified brief part 5: plan, renewal date, prominent Edit Website).
        $plan = $entitlements->currentPlan($business);
        $planSub = $plan ? Subscription::where('bundle_id', $plan->id)->whereIn('status', ['active', 'grace'])->latest('id')->first() : null;

        return view('dashboard.home', [
            'plan' => $plan,
            'planSub' => $planSub,
            'business' => $business,
            'page' => Page::where('business_id', $business->id)->first(),
            'onboarding' => $user->hasBusinessPermission('page.edit') ? $onboarding->for($business, $user) : null,
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }
}
