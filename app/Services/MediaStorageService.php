<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

        $usage = $this->getUsage();
        if ($usage['error'] === null && ($usage['used_bytes'] + $size) > self::MAX_QUOTA_BYTES) {
            throw ValidationException::withMessages([
                $errorField => 'Kuota penyimpanan media penuh (batas maksimal 5 GB). Hapus media lama terlebih dahulu.',
            ]);
        }

        $path = $file->store(trim($directory, '/'), $disk);
        if ($path === false) {
            throw ValidationException::withMessages([
                $errorField => 'Gagal mengunggah file ke penyimpanan media. Periksa konfigurasi penyimpanan.',
            ]);
        }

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

        $usage = $this->getUsage();
        if ($usage['error'] === null && ($usage['used_bytes'] + $size) > self::MAX_QUOTA_BYTES) {
            throw ValidationException::withMessages([
                $errorField => 'Kuota penyimpanan media penuh (batas maksimal 5 GB). Hapus media lama terlebih dahulu.',
            ]);
        }

        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.webp';
        $stored = Storage::disk($disk)->put($path, $compressed, 'public');

        if (! $stored) {
            throw ValidationException::withMessages([
                $errorField => 'Gagal mengunggah gambar terkompresi ke penyimpanan media. Periksa konfigurasi penyimpanan.',
            ]);
        }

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
                $this->forgetUsageCache();
            }
        } catch (Throwable) {
            // Avoid blocking record updates/deletes if remote object is already gone or unreachable.
        }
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

    public function forgetUsageCache(): void
    {
        Cache::forget(self::USAGE_CACHE_KEY);
    }

    /**
     * Compute disk usage stats across the active media disk.
     *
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
    public function getUsage(bool $fresh = false): array
    {
        if ($fresh) {
            $this->forgetUsageCache();
        }

        return Cache::remember(
            self::USAGE_CACHE_KEY,
            self::USAGE_CACHE_TTL_SECONDS,
            fn (): array => $this->scanDisk(),
        );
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
    private function scanDisk(): array
    {
        $disk = $this->disk();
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

        try {
            $storage = Storage::disk($disk);
            $files = $storage->allFiles();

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
            foreach ($files as $path) {
                $size = 0;
                $lastModified = null;

                try {
                    $size = (int) $storage->size($path);
                } catch (Throwable) {
                    $size = 0;
                }

                try {
                    $lastModified = $storage->lastModified($path);
                } catch (Throwable) {
                    $lastModified = null;
                }

                $firstSegment = strtolower(strtok($path, '/') ?: '');
                $categoryKey = array_key_exists($firstSegment, self::CATEGORY_LABELS)
                    ? $firstSegment
                    : 'lainnya';

                $totalBytes += $size;
                $categoryTotals[$categoryKey]['file_count']++;
                $categoryTotals[$categoryKey]['bytes'] += $size;

                $fileEntries[] = [
                    'path' => $path,
                    'size_bytes' => $size,
                    'last_modified' => $lastModified,
                    'category' => self::CATEGORY_LABELS[$categoryKey],
                ];
            }

            usort($fileEntries, fn (array $a, array $b): int => $b['size_bytes'] <=> $a['size_bytes']);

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
                'file_count' => count($files),
                'categories' => $categories,
                'largest_files' => array_slice($fileEntries, 0, 10),
                'checked_at' => $checkedAt,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'disk' => $disk,
                'driver' => $driver,
                'used_bytes' => 0,
                'max_bytes' => self::MAX_QUOTA_BYTES,
                'remaining_bytes' => self::MAX_QUOTA_BYTES,
                'percentage' => 0.0,
                'file_count' => 0,
                'categories' => $emptyCategories,
                'largest_files' => [],
                'checked_at' => $checkedAt,
                'error' => 'Tidak dapat membaca penyimpanan media ('.$disk.'): '.$e->getMessage(),
            ];
        }
    }
}
