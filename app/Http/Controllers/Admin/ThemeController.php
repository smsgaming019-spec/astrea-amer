<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Services\AuditLogger;
use App\Support\Contrast;
use Database\Seeders\ThemeSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Super Admin theme library (Bundle Two — Themes). A theme is colours + type + link style; every theme must
 * keep pages readable (text 4.5:1, accent 3:1). The base theme cannot be switched off. Every change is logged.
 * Whole-page custom HTML stays per business (Businesses → Page), sandboxed.
 */
class ThemeController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('admin.themes.index', ['themes' => Theme::orderBy('id')->get()]);
    }

    public function form(?Theme $theme = null): View
    {
        return view('admin.themes.form', ['theme' => $theme ?? (new Theme)->forceFill(['is_active' => true, 'tokens' => ['colors' => ['background' => '#ffffff', 'text' => '#231f20', 'accent' => '#8a6a32'], 'font' => 'sans', 'links' => 'line']])]);
    }

    public function save(Request $request, ?Theme $theme = null): RedirectResponse
    {
        $data = $request->validate([
            'key' => $theme ? ['prohibited'] : ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('themes', 'key')],
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'colors.background' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.text' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font' => ['required', Rule::in(ThemeSeeder::FONTS)],
            'links' => ['required', Rule::in(ThemeSeeder::LINK_STYLES)],
            'is_active' => ['boolean'],
        ]);
        $colors = array_map('strtolower', $data['colors']);
        if (Contrast::ratio($colors['text'], $colors['background']) < 4.5) {
            throw ValidationException::withMessages(['colors.text' => __('page.contrast_text')]);
        }
        if (Contrast::ratio($colors['accent'], $colors['background']) < 3) {
            throw ValidationException::withMessages(['colors.accent' => __('page.contrast_accent')]);
        }

        $theme ??= new Theme;
        $before = $theme->exists ? $theme->only(['name_en', 'name_ar', 'tokens', 'is_active']) : [];
        $active = (bool) ($data['is_active'] ?? false);
        if ($theme->key === 'astrea-base') {
            $active = true; // every page falls back to it
        }
        $theme->forceFill([
            'name_en' => $data['name_en'],
            'name_ar' => $data['name_ar'],
            'tokens' => ['colors' => $colors, 'font' => $data['font'], 'links' => $data['links'], 'radius' => 0],
            'adjustable' => $theme->adjustable ?? ['colors.background', 'colors.text', 'colors.accent', 'background_image', 'logo'],
            'is_active' => $active,
        ]);
        if (! $theme->exists) {
            $theme->forceFill(['key' => $data['key'], 'is_system' => false, 'created_by' => $request->user()->id]);
        }
        $theme->save();
        $this->audit->log($before ? 'theme.updated' : 'theme.created', $theme, $before, $theme->only(['name_en', 'name_ar', 'tokens', 'is_active']), $request->user());

        return redirect()->route('admin.themes.index')->with('success', __('marketing.admin.saved'));
    }
}
