<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Business;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $only = $request->query('show') === 'unread';
        $query = $only ? $request->user()->unreadNotifications() : $request->user()->notifications();

        return view('admin.notifications.index', [
            'notifications' => $query->paginate(30)->withQueryString(),
            'only' => $only,
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
        ]);
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', __('admin.all_read'));
    }
}
