<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Tracking\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Owner (and staff with "analytics") view of the business's real visits. */
class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics)
    {
    }

    public function show(Request $request): View
    {
        $business = $request->user()->business()->first();
        [$from, $to] = $this->analytics->range($request, $business);

        return view('dashboard.analytics', ['business' => $business, 'a' => $this->analytics->summary($business, $from, $to)]);
    }

    public function csv(Request $request): Response
    {
        $business = $request->user()->business()->first();
        [$from, $to] = $this->analytics->range($request, $business);

        return response($this->analytics->csv($this->analytics->summary($business, $from, $to)), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$business->slug}-visits-{$from}-{$to}.csv\"",
            'Cache-Control' => 'no-store',
        ]);
    }
}
