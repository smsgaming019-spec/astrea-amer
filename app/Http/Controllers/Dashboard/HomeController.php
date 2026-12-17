<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Onboarding;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, Onboarding $onboarding): View
    {
        $user = $request->user();
        $business = $user->business()->first();

        return view('dashboard.home', [
            'business' => $business,
            'page' => Page::where('business_id', $business->id)->first(),
            'onboarding' => $user->hasBusinessPermission('page.edit') ? $onboarding->for($business, $user) : null,
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }
}
