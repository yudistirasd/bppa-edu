<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CourseClassController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(): Response
    {
        $classes = CourseClass::query()
            ->with(['materials', 'schedules'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (CourseClass $class): array {
                $data = $class->toArray();
                $data['resolved_cover_url'] = $this->mediaStorage->url(
                    $class->cover_disk,
                    $class->cover_path,
                    $class->cover_url,
                );
                $data['materials'] = $class->materials->map(function ($m): array {
                    $mData = $m->toArray();
                    $mData['resolved_cover_url'] = $this->mediaStorage->url(
                        $m->cover_disk,
                        $m->cover_path,
                        $m->cover_url,
                    );

                    return $mData;
                })->all();

                return $data;
            });

        return Inertia::render('admin/ClassesManager', [
            'classes' => $classes,
            'materialsDisk' => $this->mediaStorage->disk(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);
        unset($validated['cover_image']);

        if ($request->hasFile('cover_image')) {
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "classes/{$validated['slug']}",
                'cover_image',
            );
            $validated['cover_disk'] = $uploaded['disk'];
            $validated['cover_path'] = $uploaded['path'];
            $validated['cover_url'] = null;
        }

        CourseClass::query()->create($validated);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil ditambahkan.']);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['slug'] = $courseClass->slug ?: $this->generateUniqueSlug($validated['name'], $courseClass->id);
        unset($validated['cover_image']);

        if ($request->hasFile('cover_image')) {
            $this->mediaStorage->delete($courseClass->cover_disk, $courseClass->cover_path);
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "classes/{$validated['slug']}",
                'cover_image',
            );
            $validated['cover_disk'] = $uploaded['disk'];
            $validated['cover_path'] = $uploaded['path'];
            $validated['cover_url'] = null;
        }

        $courseClass->update($validated);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data kelas berhasil diperbarui.']);

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        $this->mediaStorage->delete($courseClass->cover_disk, $courseClass->cover_path);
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
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'outputs' => ['required', 'array', 'min:1'],
            'outputs.*' => ['required', 'string', 'max:255'],
            'graduation_documents' => ['required', 'array', 'min:1'],
            'graduation_documents.*' => ['required', 'string', 'max:100'],
            'sort_order' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);
    }
}
