<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Tracking\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Super Admin view of one business's real visit numbers. */
class BusinessAnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics)
    {
    }

    public function show(Request $request, Business $business): View
    {
        [$from, $to] = $this->analytics->range($request, $business);

        return view('admin.businesses.analytics', ['business' => $business, 'a' => $this->analytics->summary($business, $from, $to)]);
    }

    public function csv(Request $request, Business $business): Response
    {
        [$from, $to] = $this->analytics->range($request, $business);

        return response($this->analytics->csv($this->analytics->summary($business, $from, $to)), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$business->slug}-visits-{$from}-{$to}.csv\"",
            'Cache-Control' => 'no-store',
        ]);
    }
}
