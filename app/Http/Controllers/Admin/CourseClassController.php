<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CourseClassController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function index(): Response
    {
        $classes = CourseClass::query()
            ->with(['materials', 'schedules'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/ClassesManager', [
            'classes' => $classes,
            'materialsDisk' => config('filesystems.default', 'local'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);

        CourseClass::query()->create($validated);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil ditambahkan.']);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['slug'] = $courseClass->slug ?: $this->generateUniqueSlug($validated['name'], $courseClass->id);
        $courseClass->update($validated);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data kelas berhasil diperbarui.']);

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        $courseClass->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil dihapus.']);

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    private function generateUniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kelas';
        $slug = $base;
        $suffix = 2;

        while (
            CourseClass::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClass(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:120'],
            'total_meetings' => ['required', 'integer', 'min:1', 'max:100'],
            'package_fee' => ['required', 'integer', 'min:0'],
            'per_meeting_fee' => ['required', 'integer', 'min:0'],
            'registration_fee' => ['required', 'integer', 'min:0'],
            'package_discount_note' => ['nullable', 'string', 'max:255'],
            'is_recommended_package' => ['boolean'],
            'quota' => ['required', 'integer', 'min:1', 'max:500'],
            'passing_score' => ['required', 'string', 'max:100'],
            'has_final_project' => ['boolean'],
            'final_project_brief' => ['nullable', 'string', 'max:1000'],
            'summary' => ['required', 'string', 'max:500'],
            'outputs' => ['required', 'array', 'min:1'],
            'outputs.*' => ['required', 'string', 'max:255'],
            'graduation_documents' => ['required', 'array', 'min:1'],
            'graduation_documents.*' => ['required', 'string', 'max:100'],
            'sort_order' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);
    }
}
