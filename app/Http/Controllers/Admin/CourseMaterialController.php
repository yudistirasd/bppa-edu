<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateMaterial($request);
        $disk = config('filesystems.default', 'local');

        $data = [
            'course_class_id' => $courseClass->id,
            'meeting_label' => $validated['meeting_label'],
            'title' => $validated['title'],
            'targets' => $validated['targets'],
            'deliverable' => $validated['deliverable'],
            'has_assignment' => (bool) ($validated['has_assignment'] ?? false),
            'assignment_instruction' => $validated['assignment_instruction'] ?? null,
            'is_final_project' => (bool) ($validated['is_final_project'] ?? false),
            'sort_order' => (int) ($validated['sort_order'] ?? $courseClass->materials()->count()),
        ];

        if ($request->hasFile('material_file')) {
            $file = $request->file('material_file');
            $data['material_file_disk'] = $disk;
            $data['material_file_path'] = $file->store("materials/{$courseClass->slug}", $disk);
            $data['material_file_name'] = $file->getClientOriginalName();
        }

        if ($request->hasFile('assignment_file')) {
            $file = $request->file('assignment_file');
            $data['material_file_disk'] ??= $disk;
            $data['assignment_file_path'] = $file->store("assignments/{$courseClass->slug}", $disk);
            $data['assignment_file_name'] = $file->getClientOriginalName();
        }

        CourseMaterial::query()->create($data);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Materi kelas berhasil ditambahkan.']);

        return back()->with('success', 'Materi kelas berhasil ditambahkan.');
    }

    public function update(Request $request, CourseMaterial $courseMaterial): RedirectResponse
    {
        $validated = $this->validateMaterial($request);
        $disk = config('filesystems.default', 'local');

        $data = [
            'meeting_label' => $validated['meeting_label'],
            'title' => $validated['title'],
            'targets' => $validated['targets'],
            'deliverable' => $validated['deliverable'],
            'has_assignment' => (bool) ($validated['has_assignment'] ?? false),
            'assignment_instruction' => $validated['assignment_instruction'] ?? null,
            'is_final_project' => (bool) ($validated['is_final_project'] ?? false),
            'sort_order' => (int) ($validated['sort_order'] ?? $courseMaterial->sort_order),
        ];

        if ($request->hasFile('material_file')) {
            $this->deleteStoredFile($courseMaterial->material_file_disk, $courseMaterial->material_file_path);
            $file = $request->file('material_file');
            $data['material_file_disk'] = $disk;
            $data['material_file_path'] = $file->store("materials/{$courseMaterial->courseClass->slug}", $disk);
            $data['material_file_name'] = $file->getClientOriginalName();
        }

        if ($request->hasFile('assignment_file')) {
            $this->deleteStoredFile($courseMaterial->material_file_disk, $courseMaterial->assignment_file_path);
            $file = $request->file('assignment_file');
            $data['material_file_disk'] ??= $disk;
            $data['assignment_file_path'] = $file->store("assignments/{$courseMaterial->courseClass->slug}", $disk);
            $data['assignment_file_name'] = $file->getClientOriginalName();
        }

        $courseMaterial->update($data);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Materi kelas berhasil diperbarui.']);

        return back()->with('success', 'Materi kelas berhasil diperbarui.');
    }

    public function destroy(CourseMaterial $courseMaterial): RedirectResponse
    {
        $this->deleteStoredFile($courseMaterial->material_file_disk, $courseMaterial->material_file_path);
        $this->deleteStoredFile($courseMaterial->material_file_disk, $courseMaterial->assignment_file_path);

        $courseMaterial->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Materi kelas berhasil dihapus.']);

        return back()->with('success', 'Materi kelas berhasil dihapus.');
    }

    public function download(CourseMaterial $courseMaterial, string $type = 'material'): StreamedResponse
    {
        $disk = $courseMaterial->material_file_disk ?: config('filesystems.default', 'local');
        $path = $type === 'assignment'
            ? $courseMaterial->assignment_file_path
            : $courseMaterial->material_file_path;
        $name = $type === 'assignment'
            ? ($courseMaterial->assignment_file_name ?? basename((string) $path))
            : ($courseMaterial->material_file_name ?? basename((string) $path));

        abort_if(! $path || ! Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, $name);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMaterial(Request $request): array
    {
        return $request->validate([
            'meeting_label' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'targets' => ['required', 'array', 'min:1'],
            'targets.*' => ['required', 'string', 'max:300'],
            'deliverable' => ['required', 'string', 'max:255'],
            'has_assignment' => ['boolean'],
            'assignment_instruction' => ['nullable', 'string', 'max:2000'],
            'is_final_project' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
            'material_file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx,zip', 'max:20480'],
            'assignment_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip', 'max:20480'],
        ]);
    }

    private function deleteStoredFile(?string $disk, ?string $path): void
    {
        if ($disk && $path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
