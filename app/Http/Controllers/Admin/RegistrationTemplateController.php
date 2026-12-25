<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingSection;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RegistrationTemplateController extends Controller
{
    public const SECTION_KEY = 'registration_templates';

    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'tata_tertib' => 'Tata Tertib',
        'surat_pernyataan' => 'Surat Pernyataan',
    ];

    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly LandingContentService $landingContent,
    ) {}

    public function index(): Response
    {
        $payload = $this->getPayload();

        $templates = [];
        foreach (self::LABELS as $type => $label) {
            $entry = is_array($payload[$type] ?? null) ? $payload[$type] : null;
            $hasFile = $entry && ! empty($entry['path']);

            $templates[$type] = [
                'type' => $type,
                'label' => $label,
                'name' => $entry['name'] ?? null,
                'updated_at' => $entry['updated_at'] ?? null,
                'download_url' => $hasFile ? route('registration-templates.download', $type) : null,
                'exists_in_public' => is_file(public_path("{$type}.pdf")),
                'public_url' => is_file(public_path("{$type}.pdf")) ? "/{$type}.pdf" : null,
            ];
        }

        return Inertia::render('admin/RegistrationTemplatesManager', [
            'templates' => $templates,
            'disk' => $this->mediaStorage->disk(),
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        abort_unless(array_key_exists($type, self::LABELS), 404);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'file.required' => 'Pilih file PDF terlebih dahulu.',
            'file.mimes' => 'Template harus berformat PDF.',
            'file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $payload = $this->getPayload();
        $oldEntry = is_array($payload[$type] ?? null) ? $payload[$type] : null;

        $uploaded = $this->mediaStorage->upload($validated['file'], 'templates', 'file');

        if ($oldEntry && ! empty($oldEntry['path'])) {
            $this->mediaStorage->delete($oldEntry['disk'] ?? null, $oldEntry['path']);
        }

        $payload[$type] = [
            'disk' => $uploaded['disk'],
            'path' => $uploaded['path'],
            'name' => $validated['file']->getClientOriginalName() ?: "{$type}.pdf",
            'updated_at' => now()->toIso8601String(),
        ];

        LandingSection::query()->updateOrCreate(
            ['key' => self::SECTION_KEY],
            [
                'payload' => $payload,
                'is_visible' => false,
                'updated_by' => $request->user()?->id,
            ],
        );

        $this->landingContent->forgetCache();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Template '.self::LABELS[$type].' berhasil diunggah.',
        ]);

        return back();
    }

    public function download(Request $request, string $type): RedirectResponse|StreamedResponse
    {
        abort_unless(array_key_exists($type, self::LABELS), 404);

        $payload = $this->getPayload();
        $entry = is_array($payload[$type] ?? null) ? $payload[$type] : null;

        abort_if(! $entry || empty($entry['path']), 404, 'Template belum diunggah.');

        $targetDisk = $entry['disk'] ?? $this->mediaStorage->disk();
        $path = (string) $entry['path'];
        $fileName = (string) ($entry['name'] ?? "{$type}.pdf");
        $inline = $request->boolean('inline');
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, 'File template tidak ditemukan di penyimpanan.');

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

    /**
     * @return array<string, mixed>
     */
    private function getPayload(): array
    {
        $section = LandingSection::query()->where('key', self::SECTION_KEY)->first();

        return is_array($section?->payload) ? $section->payload : [];
    }
}
