<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingContentController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/LandingContent', [
            'sections' => $this->landingContent->getAdminSections(),
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        $validKeys = array_keys(config('landing_defaults.sections', []));
        abort_unless(in_array($section, $validKeys, true), 404);

        $validated = $request->validate([
            'payload' => ['required', 'array'],
            'is_visible' => ['required', 'boolean'],
        ]);

        $this->landingContent->updateSection(
            key: $section,
            payload: $validated['payload'],
            isVisible: (bool) $validated['is_visible'],
            admin: $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Konten section berhasil disimpan.']);

        return back()->with('success', 'Konten section berhasil disimpan.');
    }

    public function reset(Request $request, string $section): RedirectResponse
    {
        $validKeys = array_keys(config('landing_defaults.sections', []));
        abort_unless(in_array($section, $validKeys, true), 404);

        $this->landingContent->resetSection($section, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Konten section dikembalikan ke default.']);

        return back()->with('success', 'Konten section dikembalikan ke default.');
    }
}
