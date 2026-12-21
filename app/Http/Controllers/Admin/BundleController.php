<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Feature;
use App\Models\Price;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Feature store: bundles, their contents and descriptions. Everything optional is locked by default.
 */
class BundleController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index()
    {
        return view('admin.bundles.index', [
            'bundles' => Bundle::with('features')->orderBy('sort')->get(),
            'features' => Feature::orderBy('is_core', 'desc')->orderBy('sort')->get(),
            'prices' => Price::whereNull('active_to')->orderBy('period')->get()->groupBy(fn ($p) => $p->bundle_id ?? 0),
        ]);
    }

    public function edit(Bundle $bundle)
    {
        return view('admin.bundles.edit', [
            'bundle' => $bundle->load('features'),
            'features' => Feature::where('is_core', false)->orderBy('sort')->get(),
        ]);
    }

    public function update(Request $request, Bundle $bundle, EntitlementService $entitlements)
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'features' => ['array'],
            'features.*' => ['integer', 'exists:features,id'],
        ]);

        $before = $bundle->only(['name_en', 'name_ar', 'is_active']) + ['features' => $bundle->features()->pluck('features.id')->all()];

        DB::transaction(function () use ($bundle, $data) {
            $bundle->fill([
                'name_en' => $data['name_en'],
                'name_ar' => $data['name_ar'],
                'description_en' => $data['description_en'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                // A plan's contents and availability are the fixed catalog (PlanCatalog): only its text is edited here.
                'is_active' => $bundle->isPlan() ? true : (bool) ($data['is_active'] ?? false),
            ])->save();
            if (! $bundle->isPlan()) {
                $bundle->features()->sync(Feature::where('is_core', false)->whereIn('id', $data['features'] ?? [])->pluck('id'));
            }
        });

        $entitlements->syncAllBusinesses();
        $this->audit->log('bundle.updated', $bundle, before: $before, after: $bundle->only(['name_en', 'name_ar', 'is_active']) + ['features' => $bundle->features()->pluck('features.id')->all()]);

        return redirect()->route('admin.bundles.index')->with('success', __('admin.saved'));
    }

    public function editFeature(Feature $feature)
    {
        return view('admin.bundles.feature', compact('feature'));
    }

    public function updateFeature(Request $request, Feature $feature)
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = $feature->only(array_keys($data));
        $feature->fill($data)->save();
        $this->audit->log('feature.updated', $feature, before: $before, after: $data);

        return redirect()->route('admin.bundles.index')->with('success', __('admin.saved'));
    }
}
