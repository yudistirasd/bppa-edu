<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateMaterial($request);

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

        if ($request->hasFile('cover_image')) {
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "materials/{$courseClass->slug}/covers",
                'cover_image',
            );
            $data['cover_disk'] = $uploaded['disk'];
            $data['cover_path'] = $uploaded['path'];
            $data['cover_url'] = null;
        }

        if ($request->hasFile('material_file')) {
            $file = $request->file('material_file');
            $uploaded = $this->mediaStorage->upload(
                $file,
                "materials/{$courseClass->slug}",
                'material_file',
            );
            $data['material_file_disk'] = $uploaded['disk'];
            $data['material_file_path'] = $uploaded['path'];
            $data['material_file_name'] = $file->getClientOriginalName();
        }

        if ($request->hasFile('assignment_file')) {
            $file = $request->file('assignment_file');
            $uploaded = $this->mediaStorage->upload(
                $file,
                "assignments/{$courseClass->slug}",
                'assignment_file',
            );
            $data['material_file_disk'] ??= $uploaded['disk'];
            $data['assignment_file_path'] = $uploaded['path'];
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

        if ($request->hasFile('cover_image')) {
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "materials/{$courseMaterial->courseClass->slug}/covers",
                'cover_image',
            );
            $data['cover_disk'] = $uploaded['disk'];
            $data['cover_path'] = $uploaded['path'];
            $data['cover_url'] = null;
        }

        if ($request->hasFile('material_file')) {
            $file = $request->file('material_file');
            $uploaded = $this->mediaStorage->upload(
                $file,
                "materials/{$courseMaterial->courseClass->slug}",
                'material_file',
            );
            $data['material_file_disk'] = $uploaded['disk'];
            $data['material_file_path'] = $uploaded['path'];
            $data['material_file_name'] = $file->getClientOriginalName();
        }

        if ($request->hasFile('assignment_file')) {
            $file = $request->file('assignment_file');
            $uploaded = $this->mediaStorage->upload(
                $file,
                "assignments/{$courseMaterial->courseClass->slug}",
                'assignment_file',
            );
            $data['material_file_disk'] ??= $uploaded['disk'];
            $data['assignment_file_path'] = $uploaded['path'];
            $data['assignment_file_name'] = $file->getClientOriginalName();
        }

        $courseMaterial->update($data);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Materi kelas berhasil diperbarui.']);

        return back()->with('success', 'Materi kelas berhasil diperbarui.');
    }

    public function destroy(CourseMaterial $courseMaterial): RedirectResponse
    {
        $courseMaterial->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Materi kelas berhasil dihapus.']);

        return back()->with('success', 'Materi kelas berhasil dihapus.');
    }

    public function download(Request $request, CourseMaterial $courseMaterial, string $type = 'material'): RedirectResponse|StreamedResponse
    {
        $disk = $courseMaterial->material_file_disk ?: config('filesystems.default', 'local');
        $path = $type === 'assignment'
            ? $courseMaterial->assignment_file_path
            : $courseMaterial->material_file_path;
        $name = $type === 'assignment'
            ? ($courseMaterial->assignment_file_name ?? basename((string) $path))
            : ($courseMaterial->material_file_name ?? basename((string) $path));

        return $this->mediaStorage->streamOrDownload($disk, $path, $name, $request->boolean('inline'));
    }

    public function deleteFile(CourseMaterial $courseMaterial, string $type): RedirectResponse
    {
        if ($type === 'material') {
            $this->mediaStorage->delete($courseMaterial->material_file_disk, $courseMaterial->material_file_path);
            $courseMaterial->update([
                'material_file_path' => null,
                'material_file_name' => null,
            ]);
            $label = 'File modul';
        } elseif ($type === 'assignment') {
            $this->mediaStorage->delete($courseMaterial->material_file_disk, $courseMaterial->assignment_file_path);
            $courseMaterial->update([
                'assignment_file_path' => null,
                'assignment_file_name' => null,
            ]);
            $label = 'File lampiran tugas';
        } elseif ($type === 'cover') {
            $this->mediaStorage->delete($courseMaterial->cover_disk, $courseMaterial->cover_path);
            $courseMaterial->update([
                'cover_disk' => null,
                'cover_path' => null,
                'cover_url' => null,
            ]);
            $label = 'Cover materi';
        } else {
            abort(404);
        }

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$label} berhasil dihapus."]);

        return back()->with('success', "{$label} berhasil dihapus.");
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
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'material_file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx,zip', 'max:20480'],
            'assignment_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip', 'max:20480'],
        ]);
    }
}
