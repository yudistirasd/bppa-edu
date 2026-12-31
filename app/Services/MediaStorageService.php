<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\LandingSection;
use App\Models\MediaFile;
use App\Models\ParticipantCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\StorageAttributes;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MediaStorageService
{
    public const MAX_QUOTA_BYTES = 5 * 1024 * 1024 * 1024; // 5 GB

    public const USAGE_CACHE_KEY = 'storage.disk_usage';

    public const USAGE_CACHE_TTL_SECONDS = 300;

    /**
     * @var array<string, string>
     */
    private const CATEGORY_LABELS = [
        'landing' => 'Media Landing & Konten',
        'classes' => 'Cover Kelas',
        'materials' => 'Materi & Cover Pertemuan',
        'assignments' => 'Berkas Tugas',
        'assignments-submissions' => 'Tugas Peserta',
        'registrations' => 'Berkas Pendaftaran & Bukti Transfer',
        'final-projects' => 'Tugas Akhir Peserta',
        'certificates' => 'Sertifikat & Transkrip',
        'blog' => 'Media Blog & Pengumuman',
        'lainnya' => 'Lainnya',
    ];

    public function disk(): string
    {
        return (string) config('filesystems.default', 's3');
    }

    /**
     * Upload a file to the configured R2/media disk while enforcing the 5 GB quota.
     *
     * @return array{disk: string, path: string, url: string, size: int}
     */
    public function upload(UploadedFile $file, string $directory, string $errorField = 'file'): array
    {
        $disk = $this->disk();
        $size = (int) ($file->getSize() ?: 0);

        if (($this->usedBytes($disk) + $size) > self::MAX_QUOTA_BYTES) {
            throw ValidationException::withMessages([
                $errorField => 'Kuota penyimpanan media penuh. Hapus media lama terlebih dahulu.',
            ]);
        }

        $options = ['disk' => $disk];
        if (config("filesystems.disks.{$disk}.driver") === 's3') {
            $options['ContentDisposition'] = $this->makeContentDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $file->getClientOriginalName(),
            );
        }

        $path = $file->store(trim($directory, '/'), $options);
        if ($path === false) {
            throw ValidationException::withMessages([
                $errorField => 'Gagal mengunggah file ke penyimpanan media. Periksa konfigurasi penyimpanan.',
            ]);
        }

        $this->recordMediaFile(
            disk: $disk,
            path: $path,
            sizeBytes: $size,
            originalName: $file->getClientOriginalName(),
            mimeType: $file->getClientMimeType(),
        );
        $this->forgetUsageCache();

        return [
            'disk' => $disk,
            'path' => $path,
            'url' => $this->url($disk, $path) ?? '',
            'size' => $size,
        ];
    }

    /**
     * Compress and resize an uploaded image to WebP (via GD) before uploading to R2/media disk.
     * Falls back to raw upload if GD cannot decode the file.
     *
     * @return array{disk: string, path: string, url: string, size: int}
     */
    public function uploadImage(
        UploadedFile $file,
        string $directory,
        string $errorField = 'image',
        int $maxWidth = 1055,
        int $quality = 80,
    ): array {
        $compressed = $this->compressToWebp($file, $maxWidth, $quality);

        if ($compressed === null) {
            return $this->upload($file, $directory, $errorField);
        }

        $disk = $this->disk();
        $size = strlen($compressed);

        if (($this->usedBytes($disk) + $size) > self::MAX_QUOTA_BYTES) {
            throw ValidationException::withMessages([
                $errorField => 'Kuota penyimpanan media penuh. Hapus media lama terlebih dahulu.',
            ]);
        }

        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.webp';
        $options = ['visibility' => 'public'];
        if (config("filesystems.disks.{$disk}.driver") === 's3') {
            $webpName = (pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'image').'.webp';
            $options['ContentDisposition'] = $this->makeContentDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $webpName,
            );
        }

        $stored = Storage::disk($disk)->put($path, $compressed, $options);

        if (! $stored) {
            throw ValidationException::withMessages([
                $errorField => 'Gagal mengunggah gambar terkompresi ke penyimpanan media. Periksa konfigurasi penyimpanan.',
            ]);
        }

        $this->recordMediaFile(
            disk: $disk,
            path: $path,
            sizeBytes: $size,
            originalName: $file->getClientOriginalName(),
            mimeType: 'image/webp',
        );
        $this->forgetUsageCache();

        return [
            'disk' => $disk,
            'path' => $path,
            'url' => $this->url($disk, $path) ?? '',
            'size' => $size,
        ];
    }

    private function compressToWebp(UploadedFile $file, int $maxWidth, int $quality): ?string
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return null;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return null;
        }

        $mime = strtolower((string) $file->getMimeType());
        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $source instanceof \GdImage) {
            return null;
        }

        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        $target = $source;
        if ($maxWidth > 0 && $origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($origHeight / $origWidth) * $newWidth);
            $resized = imagecreatetruecolor($newWidth, $newHeight);

            if ($resized instanceof \GdImage) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($source);
                $target = $resized;
            }
        } else {
            imagepalettetotruecolor($target);
            imagealphablending($target, true);
            imagesavealpha($target, true);
        }

        ob_start();
        $ok = imagewebp($target, null, max(1, min(100, $quality)));
        $data = ob_get_clean();
        imagedestroy($target);

        if (! $ok || ! is_string($data) || $data === '') {
            return null;
        }

        return $data;
    }

    public function delete(?string $disk, ?string $path): void
    {
        if (! $path) {
            return;
        }

        $targetDisk = $disk ?: $this->disk();

        try {
            if (Storage::disk($targetDisk)->exists($path)) {
                Storage::disk($targetDisk)->delete($path);
            }
        } catch (Throwable) {
            // Avoid blocking record updates/deletes if remote object is already gone or unreachable.
        }

        if (Schema::hasTable('media_files')) {
            MediaFile::query()
                ->where('disk', $targetDisk)
                ->where('path', $path)
                ->delete();
        }
        $this->forgetUsageCache();
    }

    public function usedBytes(?string $disk = null): int
    {
        if (! Schema::hasTable('media_files')) {
            return 0;
        }

        $targetDisk = $disk ?: $this->disk();

        return (int) MediaFile::query()
            ->where('disk', $targetDisk)
            ->sum('size_bytes');
    }

    private function resolveCategoryKey(string $path): string
    {
        $firstSegment = strtolower(strtok(ltrim($path, '/'), '/') ?: '');

        return array_key_exists($firstSegment, self::CATEGORY_LABELS)
            ? $firstSegment
            : 'lainnya';
    }

    private function recordMediaFile(
        string $disk,
        string $path,
        int $sizeBytes,
        ?string $originalName = null,
        ?string $mimeType = null,
        ?int $lastModifiedAt = null,
    ): void {
        if (! Schema::hasTable('media_files')) {
            return;
        }

        MediaFile::query()->updateOrCreate(
            ['disk' => $disk, 'path' => $path],
            [
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'size_bytes' => $sizeBytes,
                'category' => $this->resolveCategoryKey($path),
                'last_modified_at' => $lastModifiedAt ?? time(),
            ],
        );
    }

    /**
     * Sync media_files table from remote storage using a single recursive listing (no per-file HEAD calls).
     *
     * @return array{disk: string, synced: int, deleted: int, total_bytes: int}
     */
    public function syncFromStorage(?string $disk = null): array
    {
        $targetDisk = $disk ?: $this->disk();
        $storage = Storage::disk($targetDisk);

        $seenPaths = [];
        $now = now();
        $rows = [];

        foreach ($storage->listContents('', true) as $item) {
            if (! $item instanceof StorageAttributes || ! $item->isFile()) {
                continue;
            }

            $path = $item->path();
            $seenPaths[] = $path;
            $rows[] = [
                'id' => Str::uuid()->toString(),
                'disk' => $targetDisk,
                'path' => $path,
                'size_bytes' => (int) ($item->fileSize() ?? 0),
                'category' => $this->resolveCategoryKey($path),
                'last_modified_at' => $item->lastModified(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (Schema::hasTable('media_files')) {
            foreach (array_chunk($rows, 200) as $chunk) {
                MediaFile::query()->upsert(
                    $chunk,
                    ['disk', 'path'],
                    ['size_bytes', 'category', 'last_modified_at', 'updated_at'],
                );
            }

            $deleted = MediaFile::query()
                ->where('disk', $targetDisk)
                ->when($seenPaths !== [], fn ($q) => $q->whereNotIn('path', $seenPaths))
                ->delete();
        } else {
            $deleted = 0;
        }

        $this->forgetUsageCache();

        return [
            'disk' => $targetDisk,
            'synced' => count($rows),
            'deleted' => $deleted,
            'total_bytes' => (int) array_sum(array_column($rows, 'size_bytes')),
        ];
    }

    /**
     * Extract a managed storage path (e.g. "landing/{uuid}.webp") from a public URL.
     * Returns null for local static assets (like /images/...) or unrelated URLs.
     */
    public function extractManagedPath(string $url, string $prefix = 'landing/'): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $urlPath = parse_url($trimmed, PHP_URL_PATH);
        if (! is_string($urlPath) || $urlPath === '') {
            return null;
        }

        $normalizedPrefix = trim($prefix, '/').'/';
        $pattern = '#(?:^|/)('.preg_quote($normalizedPrefix, '#').'[A-Za-z0-9\-_.]+\.(?:webp|jpe?g|png|gif))$#i';

        if (! preg_match($pattern, $urlPath, $matches)) {
            return null;
        }

        return $matches[1];
    }

    public function url(?string $disk, ?string $path, ?string $directUrl = null): ?string
    {
        if ($directUrl !== null && trim($directUrl) !== '') {
            return $directUrl;
        }

        if (! $path) {
            return null;
        }

        try {
            return Storage::disk($disk ?: $this->disk())->url($path);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Stream an inline preview (preferring the configured custom public URL) or force a file download.
     */
    public function streamOrDownload(
        ?string $disk,
        ?string $path,
        ?string $name = null,
        bool $inline = false,
        string $notFoundMessage = 'Berkas tidak ditemukan di penyimpanan.',
    ): RedirectResponse|StreamedResponse {
        abort_if(! $path, 404, 'Berkas belum tersedia.');

        $targetDisk = $disk ?: $this->disk();
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, $notFoundMessage);

        $fileName = $name ?: basename($path);

        if ($inline) {
            $configuredUrl = config("filesystems.disks.{$targetDisk}.url");
            if (is_string($configuredUrl) && trim($configuredUrl) !== '') {
                return redirect()->away($storage->url($path));
            }

            return $storage->response($path, $fileName);
        }

        if (config("filesystems.disks.{$targetDisk}.driver") === 's3') {
            try {
                $url = $storage->temporaryUrl($path, now()->addMinutes(5), [
                    'ResponseContentDisposition' => $this->makeContentDisposition(
                        HeaderUtils::DISPOSITION_ATTACHMENT,
                        $fileName,
                    ),
                ]);

                $configuredUrl = config("filesystems.disks.{$targetDisk}.url");
                if (is_string($configuredUrl) && trim($configuredUrl) !== '') {
                    $parsed = parse_url($url);
                    if (is_array($parsed) && isset($parsed['scheme'], $parsed['host'])) {
                        $generatedHost = $parsed['scheme'].'://'.$parsed['host'];
                        $url = str_replace($generatedHost, rtrim($configuredUrl, '/'), $url).'&download=1';
                    }
                }

                return redirect()->away($url);
            } catch (Throwable) {
                // Fallback to server-side stream download if temporary URL generation fails.
            }
        }

        return $storage->download($path, $fileName);
    }

    /**
     * Stream a file download directly through the application server with an explicit filename.
     */
    public function streamDownload(
        ?string $disk,
        ?string $path,
        string $fileName,
        string $notFoundMessage = 'Berkas tidak ditemukan di penyimpanan.',
    ): StreamedResponse {
        abort_if(! $path, 404, 'Berkas belum tersedia.');

        $targetDisk = $disk ?: $this->disk();
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, $notFoundMessage);

        return $storage->download($path, $fileName);
    }

    /**
     * Stream an image download converted to JPG with an explicit filename.
     */
    public function streamImageAsJpg(
        ?string $disk,
        ?string $path,
        string $baseName,
        int $quality = 90,
        string $notFoundMessage = 'Berkas tidak ditemukan di penyimpanan.',
    ): Response|StreamedResponse {
        abort_if(! $path, 404, 'Berkas belum tersedia.');

        $targetDisk = $disk ?: $this->disk();
        $storage = Storage::disk($targetDisk);

        abort_if(! $storage->exists($path), 404, $notFoundMessage);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $cleanBase = trim($baseName) !== '' ? trim($baseName) : 'foto-peserta';

        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            return $storage->download($path, "{$cleanBase}.jpg");
        }

        $contents = $storage->get($path);
        $jpgBytes = $contents !== null ? $this->convertToJpgBytes($contents, $quality) : null;

        if ($jpgBytes !== null) {
            return response($jpgBytes, 200, [
                'Content-Type' => 'image/jpeg',
                'Content-Disposition' => $this->makeContentDisposition(
                    HeaderUtils::DISPOSITION_ATTACHMENT,
                    "{$cleanBase}.jpg",
                ),
            ]);
        }

        return $storage->download($path, $ext !== '' ? "{$cleanBase}.{$ext}" : $cleanBase);
    }

    /**
     * Convert raw image bytes (e.g. WEBP/PNG) into JPG bytes with a white background.
     */
    public function convertToJpgBytes(string $contents, int $quality = 90): ?string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }

        $source = @imagecreatefromstring($contents);
        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas) {
            imagedestroy($source);

            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        $ok = imagejpeg($canvas, null, max(1, min(100, $quality)));
        $encoded = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        if (! $ok || ! is_string($encoded) || $encoded === '') {
            return null;
        }

        return $encoded;
    }

    private function makeContentDisposition(string $disposition, string $fileName): string
    {
        $safeName = str_replace(['/', '\\'], '-', $fileName);
        $fallbackName = preg_replace(
            '/[^\x20-\x7e]/',
            '',
            str_replace(['%', '/', '\\'], '-', Str::ascii($safeName)),
        ) ?: 'download';

        return HeaderUtils::makeDisposition($disposition, $safeName, $fallbackName);
    }

    public function forgetUsageCache(): void
    {
        Cache::forget(self::USAGE_CACHE_KEY);
    }

    /**
     * Collect active storage paths with display metadata (original name, download route).
     *
     * @return array<string, array{label: string, display_name: string|null, download_url: string|null}>
     */
    public function getReferencedMeta(): array
    {
        $refs = [];
        $addRef = function (
            ?string $path,
            string $label,
            ?string $displayName = null,
            ?string $downloadUrl = null,
        ) use (&$refs): void {
            if ($path === null) {
                return;
            }
            $normalized = ltrim(trim($path), '/');
            if ($normalized === '') {
                return;
            }
            if (! isset($refs[$normalized])) {
                $refs[$normalized] = [
                    'label' => $label,
                    'display_name' => $displayName ?: null,
                    'download_url' => $downloadUrl ?: null,
                ];
            } elseif ($refs[$normalized]['display_name'] === null && $displayName) {
                $refs[$normalized]['display_name'] = $displayName;
                $refs[$normalized]['download_url'] = $downloadUrl ?: $refs[$normalized]['download_url'];
            }
        };

        $prefixes = ['landing', 'blog', 'classes', 'materials', 'assignments', 'assignments-submissions', 'registrations', 'final-projects', 'certificates'];
        $scanValue = function (mixed $node, string $label) use (&$scanValue, $addRef, $prefixes): void {
            if (is_string($node)) {
                foreach ($prefixes as $prefix) {
                    $pattern = '#(?:^|/|["\'])('.preg_quote($prefix, '#').'/[A-Za-z0-9\-_./]+\.(?:webp|jpe?g|png|gif|pdf|pptx?|docx?|zip))#i';
                    if (preg_match_all($pattern, $node, $matches)) {
                        foreach ($matches[1] as $matchedPath) {
                            $addRef($matchedPath, $label);
                        }
                    }
                }

                return;
            }

            if (is_array($node)) {
                foreach ($node as $item) {
                    $scanValue($item, $label);
                }
            }
        };

        if (Schema::hasTable('blog_posts')) {
            BlogPost::query()->select(['title', 'cover_path', 'content'])->chunk(100, function ($posts) use ($addRef, $scanValue): void {
                foreach ($posts as $post) {
                    $addRef($post->cover_path, 'Berita', $post->title ? "Cover: {$post->title}" : null);
                    $scanValue($post->content, 'Berita');
                }
            });
        }

        if (Schema::hasTable('course_classes')) {
            CourseClass::query()->select(['name', 'cover_path', 'cover_images'])->chunk(100, function ($classes) use ($addRef): void {
                foreach ($classes as $class) {
                    $addRef($class->cover_path, 'Kelas', $class->name ? "Cover: {$class->name}" : null);
                    foreach ($class->cover_images ?? [] as $img) {
                        if (is_array($img) && ! empty($img['path'])) {
                            $addRef($img['path'], 'Kelas', $class->name ? "Slider: {$class->name}" : null);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('course_materials')) {
            CourseMaterial::query()
                ->whereHas('courseClass')
                ->select(['id', 'title', 'cover_path', 'material_file_path', 'material_file_name', 'assignment_file_path', 'assignment_file_name'])
                ->chunk(100, function ($materials) use ($addRef): void {
                    foreach ($materials as $material) {
                        $addRef($material->cover_path, 'Materi', $material->title ? "Cover: {$material->title}" : null);
                        $addRef(
                            $material->material_file_path,
                            'Materi',
                            $material->material_file_name,
                            $material->material_file_path ? "/admin/materials/{$material->id}/download/material" : null,
                        );
                        $addRef(
                            $material->assignment_file_path,
                            'Tugas',
                            $material->assignment_file_name,
                            $material->assignment_file_path ? "/admin/materials/{$material->id}/download/assignment" : null,
                        );
                    }
                });
        }

        if (Schema::hasTable('landing_sections')) {
            LandingSection::query()->select(['payload'])->chunk(100, function ($sections) use ($scanValue): void {
                foreach ($sections as $section) {
                    $scanValue($section->payload, 'Konten Landing');
                }
            });
        }

        if (Schema::hasTable('course_registrations')) {
            CourseRegistration::query()
                ->select([
                    'id',
                    'registration_number',
                    'tata_tertib_path',
                    'tata_tertib_name',
                    'surat_pernyataan_path',
                    'surat_pernyataan_name',
                    'payment_proof_path',
                    'payment_proof_name',
                ])
                ->chunk(100, function ($registrations) use ($addRef): void {
                    foreach ($registrations as $registration) {
                        $addRef(
                            $registration->tata_tertib_path,
                            'Pendaftaran',
                            $registration->tata_tertib_name,
                            $registration->tata_tertib_path ? "/registrations/{$registration->id}/files/tata_tertib" : null,
                        );
                        $addRef(
                            $registration->surat_pernyataan_path,
                            'Pendaftaran',
                            $registration->surat_pernyataan_name,
                            $registration->surat_pernyataan_path ? "/registrations/{$registration->id}/files/surat_pernyataan" : null,
                        );
                        $addRef(
                            $registration->payment_proof_path,
                            'Pendaftaran',
                            $registration->payment_proof_name,
                            $registration->payment_proof_path ? "/registrations/{$registration->id}/files/payment_proof" : null,
                        );
                    }
                });
        }

        if (Schema::hasTable('final_project_submissions')) {
            FinalProjectSubmission::query()
                ->select(['id', 'file_path', 'file_name'])
                ->chunk(100, function ($submissions) use ($addRef): void {
                    foreach ($submissions as $submission) {
                        $addRef(
                            $submission->file_path,
                            'Tugas Akhir',
                            $submission->file_name,
                            "/final-projects/{$submission->id}/download",
                        );
                    }
                });
        }

        if (Schema::hasTable('participant_certificates')) {
            ParticipantCertificate::query()
                ->select(['id', 'file_path', 'file_name', 'document_type'])
                ->chunk(100, function ($certificates) use ($addRef): void {
                    foreach ($certificates as $certificate) {
                        $label = $certificate->document_type === 'transcript' ? 'Transkrip' : 'Sertifikat';
                        $addRef(
                            $certificate->file_path,
                            $label,
                            $certificate->file_name,
                            "/certificates/{$certificate->id}/download",
                        );
                    }
                });
        }

        return $refs;
    }

    /**
     * Collect all storage paths currently referenced by active (non-soft-deleted) records.
     *
     * @return array<string, string> Map of normalized path => source label
     */
    public function getReferencedPaths(): array
    {
        return array_map(
            fn (array $meta): string => $meta['label'],
            $this->getReferencedMeta(),
        );
    }

    /**
     * Compute disk usage stats across the active media disk and annotate live DB references.
     *
     * @return array{
     *     disk: string,
     *     driver: string,
     *     used_bytes: int,
     *     max_bytes: int,
     *     remaining_bytes: int,
     *     percentage: float,
     *     file_count: int,
     *     in_use_count: int,
     *     orphan_count: int,
     *     categories: array<int, array{key: string, label: string, file_count: int, bytes: int}>,
     *     largest_files: array<int, array{path: string, size_bytes: int, last_modified: int|null, category: string, in_use: bool, used_by: string|null, can_delete: bool}>,
     *     files: array<int, array{path: string, size_bytes: int, last_modified: int|null, category: string, in_use: bool, used_by: string|null, can_delete: bool}>,
     *     checked_at: string,
     *     error: string|null
     * }
     */
    public function getUsage(bool $fresh = false): array
    {
        $disk = $this->disk();
        $syncError = null;

        if (Schema::hasTable('media_files')) {
            if ($fresh || MediaFile::query()->where('disk', $disk)->doesntExist()) {
                try {
                    $this->syncFromStorage($disk);
                } catch (Throwable $e) {
                    $syncError = 'Tidak dapat menyinkronkan penyimpanan media ('.$disk.'): '.$e->getMessage();
                }
            }
        }

        if ($fresh) {
            $this->forgetUsageCache();
        }

        $stats = Cache::remember(
            self::USAGE_CACHE_KEY,
            self::USAGE_CACHE_TTL_SECONDS,
            fn (): array => $this->buildUsageFromDatabase($disk, $syncError),
        );

        $references = $this->getReferencedMeta();
        $annotate = function (array $entry) use ($references, $stats): array {
            $normalized = ltrim(trim($entry['path']), '/');
            $meta = $references[$normalized] ?? null;
            $usedBy = $meta['label'] ?? null;

            return [
                ...$entry,
                'url' => $entry['url'] ?? $this->url($stats['disk'] ?? null, $entry['path']),
                'display_name' => $meta['display_name'] ?? null,
                'download_url' => $meta['download_url'] ?? null,
                'in_use' => $usedBy !== null,
                'used_by' => $usedBy,
                'can_delete' => $usedBy === null,
            ];
        };

        $files = array_map($annotate, $stats['files'] ?? $stats['largest_files'] ?? []);
        $inUseCount = 0;
        $orphanCount = 0;
        foreach ($files as $file) {
            if ($file['in_use']) {
                $inUseCount++;
            } else {
                $orphanCount++;
            }
        }

        return [
            ...$stats,
            'in_use_count' => $inUseCount,
            'orphan_count' => $orphanCount,
            'files' => $files,
            'largest_files' => array_slice($files, 0, 10),
        ];
    }

    /**
     * @return array{
     *     disk: string,
     *     driver: string,
     *     used_bytes: int,
     *     max_bytes: int,
     *     remaining_bytes: int,
     *     percentage: float,
     *     file_count: int,
     *     categories: array<int, array{key: string, label: string, file_count: int, bytes: int}>,
     *     largest_files: array<int, array{path: string, size_bytes: int, last_modified: int|null, category: string}>,
     *     checked_at: string,
     *     error: string|null
     * }
     */
    private function buildUsageFromDatabase(string $disk, ?string $syncError = null): array
    {
        $driver = (string) config("filesystems.disks.{$disk}.driver", 'unknown');
        $checkedAt = now()->toIso8601String();

        $emptyCategories = array_map(
            fn (string $key, string $label): array => [
                'key' => $key,
                'label' => $label,
                'file_count' => 0,
                'bytes' => 0,
            ],
            array_keys(self::CATEGORY_LABELS),
            array_values(self::CATEGORY_LABELS),
        );

        if (! Schema::hasTable('media_files')) {
            return [
                'disk' => $disk,
                'driver' => $driver,
                'used_bytes' => 0,
                'max_bytes' => self::MAX_QUOTA_BYTES,
                'remaining_bytes' => self::MAX_QUOTA_BYTES,
                'percentage' => 0.0,
                'file_count' => 0,
                'categories' => $emptyCategories,
                'files' => [],
                'largest_files' => [],
                'checked_at' => $checkedAt,
                'error' => $syncError ?? 'Tabel media_files belum tersedia.',
            ];
        }

        $records = MediaFile::query()
            ->where('disk', $disk)
            ->orderByDesc('size_bytes')
            ->get();

        $totalBytes = 0;
        $categoryTotals = [];
        foreach (self::CATEGORY_LABELS as $key => $label) {
            $categoryTotals[$key] = [
                'key' => $key,
                'label' => $label,
                'file_count' => 0,
                'bytes' => 0,
            ];
        }

        $fileEntries = [];
        foreach ($records as $record) {
            $categoryKey = array_key_exists($record->category, self::CATEGORY_LABELS)
                ? $record->category
                : 'lainnya';

            $totalBytes += $record->size_bytes;
            $categoryTotals[$categoryKey]['file_count']++;
            $categoryTotals[$categoryKey]['bytes'] += $record->size_bytes;

            $fileEntries[] = [
                'path' => $record->path,
                'url' => $this->url($disk, $record->path),
                'size_bytes' => $record->size_bytes,
                'last_modified' => $record->last_modified_at,
                'category' => self::CATEGORY_LABELS[$categoryKey],
                'category_key' => $categoryKey,
            ];
        }

        $categories = array_values($categoryTotals);
        usort($categories, fn (array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

        $remaining = max(0, self::MAX_QUOTA_BYTES - $totalBytes);
        $percentage = round(min(100, ($totalBytes / self::MAX_QUOTA_BYTES) * 100), 2);

        return [
            'disk' => $disk,
            'driver' => $driver,
            'used_bytes' => $totalBytes,
            'max_bytes' => self::MAX_QUOTA_BYTES,
            'remaining_bytes' => $remaining,
            'percentage' => $percentage,
            'file_count' => $records->count(),
            'categories' => $categories,
            'files' => $fileEntries,
            'largest_files' => array_slice($fileEntries, 0, 10),
            'checked_at' => $checkedAt,
            'error' => $syncError,
        ];
    }
}
