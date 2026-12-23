<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParticipantCertificate;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CertificateController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'course_class_id' => ['required', 'uuid', 'exists:course_classes,id'],
            'document_type' => ['required', Rule::in(['certificate', 'transcript'])],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'document_file.required' => 'Pilih file sertifikat atau transkrip.',
            'document_file.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
            'document_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('document_file');
        $uploaded = $this->mediaStorage->upload(
            $file,
            "certificates/{$validated['course_class_id']}/{$validated['user_id']}",
            'document_file',
        );

        $existing = ParticipantCertificate::query()
            ->where('user_id', $validated['user_id'])
            ->where('course_class_id', $validated['course_class_id'])
            ->where('document_type', $validated['document_type'])
            ->first();

        if ($existing) {
            $this->mediaStorage->delete($existing->file_disk, $existing->file_path);
            $existing->update([
                'document_number' => $validated['document_number'] ?? $existing->document_number,
                'file_disk' => $uploaded['disk'],
                'file_path' => $uploaded['path'],
                'file_name' => $file->getClientOriginalName(),
                'issued_by' => $request->user()->id,
                'issued_at' => now(),
            ]);
        } else {
            ParticipantCertificate::query()->create([
                'user_id' => $validated['user_id'],
                'course_class_id' => $validated['course_class_id'],
                'document_type' => $validated['document_type'],
                'document_number' => $validated['document_number'] ?? null,
                'file_disk' => $uploaded['disk'],
                'file_path' => $uploaded['path'],
                'file_name' => $file->getClientOriginalName(),
                'issued_by' => $request->user()->id,
                'issued_at' => now(),
            ]);
        }

        $label = $validated['document_type'] === 'transcript' ? 'Transkrip' : 'Sertifikat';
        Inertia::flash('toast', ['type' => 'success', 'message' => "{$label} berhasil diupload."]);

        return back();
    }

    public function destroy(ParticipantCertificate $certificate): RedirectResponse
    {
        $this->mediaStorage->delete($certificate->file_disk, $certificate->file_path);
        $certificate->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen berhasil dihapus.']);

        return back();
    }
}
