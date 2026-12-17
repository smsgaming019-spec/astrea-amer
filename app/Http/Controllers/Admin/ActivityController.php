<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'business' => ['nullable', 'integer'],
            'actor' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = AuditLog::query()
            ->when($data['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($data['business'] ?? null, fn ($q, $id) => $q->where('business_id', $id))
            ->when($data['actor'] ?? null, fn ($q, $id) => $q->where('actor_user_id', $id))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'filters' => $data,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
            'actorNames' => User::withTrashed()->whereIn('id', $logs->pluck('actor_user_id')->filter())->pluck('name', 'id'),
        ]);
    }
}
