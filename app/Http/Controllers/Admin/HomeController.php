<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivationRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Subscription;

/**
 * Overview: real counts only, straight from the database.
 */
class HomeController extends Controller
{
    public function __invoke()
    {
        $real = Business::where('is_demo', false);

        return view('admin.home', [
            'businessesActive' => (clone $real)->where('status', BusinessStatus::Active)->count(),
            'businessesSuspended' => (clone $real)->where('status', BusinessStatus::Suspended)->count(),
            'pendingRequests' => ActivationRequest::where('status', 'pending')->count(),
            'expiringSoon' => Subscription::where('status', 'active')->whereNotNull('expires_at')->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
            'inGrace' => Subscription::where('status', 'grace')->count(),
            'unpaid' => Invoice::where('status', 'issued')->selectRaw('currency, SUM(total) as total, COUNT(*) as n')->groupBy('currency')->get(),
            'overdue' => Invoice::where('status', 'issued')->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->count(),
            'requests' => ActivationRequest::where('status', 'pending')->latest('id')->limit(5)->get(),
            'expiring' => Subscription::whereIn('status', ['active', 'grace'])->whereNotNull('expires_at')->where('expires_at', '<=', now()->addDays(7))->orderBy('expires_at')->limit(8)->get(),
            'activity' => AuditLog::latest('id')->limit(8)->get(),
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
            'bundleNames' => \App\Models\Bundle::all()->pluck('label', 'id'),
        ]);
    }
}
