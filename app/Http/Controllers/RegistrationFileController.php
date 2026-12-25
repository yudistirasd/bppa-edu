<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RegistrationFileController extends Controller
{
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

        return $this->streamFromDisk($disk, $path, $name, $request->boolean('inline'));
    }

    public function finalProject(Request $request, FinalProjectSubmission $submission): RedirectResponse|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $submission->user_id === $user->id), 403);

        return $this->streamFromDisk($submission->file_disk, $submission->file_path, $submission->file_name, $request->boolean('inline'));
    }

    public function certificate(Request $request, ParticipantCertificate $certificate): RedirectResponse|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'admin' || $certificate->user_id === $user->id), 403);

        return $this->streamFromDisk($certificate->file_disk, $certificate->file_path, $certificate->file_name, $request->boolean('inline'));
    }

    private function streamFromDisk(?string $disk, ?string $path, ?string $name, bool $inline = false): RedirectResponse|StreamedResponse
    {
        abort_if(! $path, 404, 'Berkas belum tersedia.');

        $targetDisk = $disk ?: (string) config('filesystems.default', 's3');
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        $fileName = $name ?: basename($path);
        $disposition = $inline ? 'inline' : 'attachment';

        try {
            $temporaryUrl = $storage->temporaryUrl(
                $path,
                now()->addMinutes(10),
                [
                    'ResponseContentDisposition' => $disposition.'; filename="'.addslashes($fileName).'"',
                ],
            );

            return redirect()->away($temporaryUrl);
        } catch (Throwable) {
            if ($inline) {
                return $storage->response($path, $fileName);
            }

            return $storage->download($path, $fileName);
        }
    }
}
