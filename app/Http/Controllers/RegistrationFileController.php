<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationFileController extends Controller
{
    public function registrationFile(Request $request, CourseRegistration $registration, string $type): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $registration->user_id === $user->id), 403);

        [$disk, $path, $name] = match ($type) {
            'tata_tertib' => [$registration->tata_tertib_disk, $registration->tata_tertib_path, $registration->tata_tertib_name],
            'surat_pernyataan' => [$registration->surat_pernyataan_disk, $registration->surat_pernyataan_path, $registration->surat_pernyataan_name],
            'payment_proof' => [$registration->payment_proof_disk, $registration->payment_proof_path, $registration->payment_proof_name],
            default => abort(404),
        };

        return $this->streamFromDisk($disk, $path, $name);
    }

    public function finalProject(Request $request, FinalProjectSubmission $submission): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $submission->user_id === $user->id), 403);

        return $this->streamFromDisk($submission->file_disk, $submission->file_path, $submission->file_name);
    }

    public function certificate(Request $request, ParticipantCertificate $certificate): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $certificate->user_id === $user->id), 403);

        return $this->streamFromDisk($certificate->file_disk, $certificate->file_path, $certificate->file_name);
    }

    private function streamFromDisk(?string $disk, ?string $path, ?string $name): StreamedResponse
    {
        abort_if(! $path, 404, 'Berkas belum tersedia.');

        $targetDisk = $disk ?: (string) config('filesystems.default', 's3');
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return $storage->download($path, $name ?: basename($path));
    }
}
