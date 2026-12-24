<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminGuide;
use Illuminate\View\View;

/** Super Admin: how to do every job, as an index and one page of drawn steps per job. */
class GuideController extends Controller
{
    public function index(): View
    {
        return view('admin.guide.index', ['groups' => AdminGuide::all()]);
    }

    public function show(string $guide): View
    {
        $found = AdminGuide::find($guide) ?? abort(404);

        return view('admin.guide.show', $found + ['words' => __('guide.items')[$guide]]);
    }
}
