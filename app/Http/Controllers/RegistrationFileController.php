<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationFileController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function registrationFile(Request $request, CourseRegistration $registration, string $type): RedirectResponse|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $registration->user_id === $user->id), 403);

        [$disk, $path, $name] = match ($type) {
            'tata_tertib' => [$registration->tata_tertib_disk, $registration->tata_tertib_path, $registration->tata_tertib_name],
            'surat_pernyataan' => [$registration->surat_pernyataan_disk, $registration->surat_pernyataan_path, $registration->surat_pernyataan_name],
            'payment_proof' => [$registration->payment_proof_disk, $registration->payment_proof_path, $registration->payment_proof_name],
            default => abort(404),
        };

        return $this->mediaStorage->streamOrDownload($disk, $path, $name, $request->boolean('inline'));
    }

    public function finalProject(Request $request, FinalProjectSubmission $submission): RedirectResponse|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $submission->user_id === $user->id), 403);

        return $this->mediaStorage->streamOrDownload($submission->file_disk, $submission->file_path, $submission->file_name, $request->boolean('inline'));
    }

    public function certificate(Request $request, ParticipantCertificate $certificate): RedirectResponse|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $certificate->user_id === $user->id), 403);

        return $this->mediaStorage->streamOrDownload($certificate->file_disk, $certificate->file_path, $certificate->file_name, $request->boolean('inline'));
    }
}
