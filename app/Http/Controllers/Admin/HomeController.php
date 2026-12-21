<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Support\AdminAttention;

/**
 * Overview: "Needs attention" first — pending requests, upcoming renewals, grace periods and suspended
 * businesses — each row linking to the exact record. Real counts only, straight from the database.
 */
class HomeController extends Controller
{
    private const ROWS = 8;

    public function __invoke(AdminAttention $attention)
    {
        $requests = $attention->pendingRequests();
        $renewals = $attention->upcomingRenewals();
        $grace = $attention->inGrace();
        $suspended = $attention->suspended();
        $legacy = $attention->legacyReview();

        return view('admin.home', [
            'requests' => $requests->take(self::ROWS),
            'requestsCount' => $requests->count(),
            'renewals' => $renewals->take(self::ROWS),
            'renewalsCount' => $renewals->count(),
            'grace' => $grace->take(self::ROWS),
            'graceCount' => $grace->count(),
            'suspended' => $suspended->take(self::ROWS),
            'suspendedCount' => $suspended->count(),
            'legacy' => $legacy->take(self::ROWS),
            'legacyCount' => $legacy->count(),
            'renewalDays' => AdminAttention::RENEWAL_DAYS,
            'businessesActive' => Business::where('is_demo', false)->where('status', BusinessStatus::Active)->count(),
            'unpaid' => Invoice::where('status', 'issued')->selectRaw('currency, SUM(total) as total, COUNT(*) as n')->groupBy('currency')->get(),
            'overdue' => Invoice::where('status', 'issued')->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->count(),
            'activity' => AuditLog::latest('id')->limit(8)->get(),
            'businesses' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'slug', 'timezone'])->keyBy('id'),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
        ]);
    }
}
