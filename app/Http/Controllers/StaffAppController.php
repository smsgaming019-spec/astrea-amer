<?php

namespace App\Http\Controllers;

use App\Services\Loyalty\LoyaltyService;
use App\Services\PageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ASTREA Staff: one phone screen for the person at the counter. Same accounts, permission
 * (redemptions.redeem) and actions as the cashier screen of the dashboard; nothing else is reachable here.
 */
class StaffAppController extends Controller
{
    public function __construct(private LoyaltyService $loyalty) {}

    public function show(Request $request, PageService $pages): View
    {
        $business = $request->user()->business()->first();

        return view('staff.app', $pages->publishedBrand($business) + [
            'business' => $business,
            'user' => $request->user(),
            'claims' => $this->loyalty->pendingClaims($business),
        ]);
    }

    /** The waiting list alone, for the automatic refresh. */
    public function claims(Request $request): View
    {
        $business = $request->user()->business()->first();

        return view('staff._claims', ['business' => $business, 'claims' => $this->loyalty->pendingClaims($business)]);
    }

    /** Lets the phone add the page to its home screen and open it full screen. Holds no business data. */
    public function manifest(): JsonResponse
    {
        return response()->json([
            'id' => '/staff', 'name' => 'ASTREA Staff', 'short_name' => 'ASTREA Staff',
            'start_url' => route('staff.home', absolute: false), 'scope' => '/', 'display' => 'standalone',
            'background_color' => '#231F20', 'theme_color' => '#231F20',
            'icons' => array_map(fn ($s) => ['src' => "/brand/app-$s.png", 'sizes' => "{$s}x{$s}", 'type' => 'image/png', 'purpose' => 'any maskable'], [192, 512]),
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }
}
