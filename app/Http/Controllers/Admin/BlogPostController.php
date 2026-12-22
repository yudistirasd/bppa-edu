<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(): Response
    {
        $posts = BlogPost::query()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (BlogPost $post): array {
                $data = $post->toArray();
                $data['resolved_cover_url'] = $this->mediaStorage->url(
                    $post->cover_disk,
                    $post->cover_path,
                    $post->cover_url,
                );

                return $data;
            });

        return Inertia::render('admin/BeritaManager', [
            'posts' => $posts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);
        $slug = $this->generateUniqueSlug($validated['title']);

        $data = [
            'slug' => $slug,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'published_label' => $validated['published_label'],
            'published_at' => now(),
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'author_id' => $request->user()?->id,
        ];

        if ($request->hasFile('cover_image')) {
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "blog/{$slug}",
                'cover_image',
            );
            $data['cover_disk'] = $uploaded['disk'];
            $data['cover_path'] = $uploaded['path'];
            $data['cover_url'] = null;
        }

        BlogPost::query()->create($data);

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berita berhasil ditambahkan.']);

        return back()->with('success', 'Berita berhasil ditambahkan.');
    }

    public function update(Request $request, BlogPost $blogPost): RedirectResponse
    {
        $validated = $this->validatePost($request);
        $slug = $blogPost->slug ?: $this->generateUniqueSlug($validated['title'], $blogPost->id);

        $data = [
            'slug' => $slug,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'published_label' => $validated['published_label'],
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ];

        if ($request->hasFile('cover_image')) {
            $this->mediaStorage->delete($blogPost->cover_disk, $blogPost->cover_path);
            $uploaded = $this->mediaStorage->uploadImage(
                $request->file('cover_image'),
                "blog/{$slug}",
                'cover_image',
            );
            $data['cover_disk'] = $uploaded['disk'];
            $data['cover_path'] = $uploaded['path'];
            $data['cover_url'] = null;
        }

        $blogPost->update($data);

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berita berhasil diperbarui.']);

        return back()->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $this->mediaStorage->delete($blogPost->cover_disk, $blogPost->cover_path);
        $blogPost->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berita berhasil dihapus.']);

        return back()->with('success', 'Berita berhasil dihapus.');
    }

    private function generateUniqueSlug(string $title, ?string $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'berita';
        $slug = $base;
        $suffix = 2;

        while (
            BlogPost::query()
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
    private function validatePost(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'in:Pengumuman,Panduan,Kurikulum'],
            'title' => ['required', 'string', 'max:200'],
            'published_label' => ['required', 'string', 'max:60'],
            'summary' => ['required', 'string', 'max:400'],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:1024',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof \Illuminate\Http\UploadedFile) {
                        return;
                    }

                    $size = @getimagesize($value->getRealPath());
                    if (! is_array($size) || empty($size[0]) || empty($size[1])) {
                        $fail('File gambar cover tidak valid atau tidak dapat dibaca.');

                        return;
                    }

                    [$width, $height] = $size;
                    if ($width < 640) {
                        $fail("Resolusi cover berita terlalu kecil ({$width}×{$height} px). Minimal lebar 640 px (disarankan 1280×720 px).");

                        return;
                    }

                    $ratio = $width / $height;
                    $targetRatio = 16 / 9;
                    if (abs($ratio - $targetRatio) > 0.08) {
                        $ratioFormatted = number_format($ratio, 2, '.', '');
                        $fail("Rasio cover berita harus 16:9 landscape (terdeteksi {$width}×{$height} px / rasio {$ratioFormatted}:1). Disarankan 1280×720 px atau 1920×1080 px.");
                    }
                },
            ],
            'content' => ['required', 'array', 'min:1'],
            'content.*' => [
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value)) {
                        if (trim($value) === '' || mb_strlen($value) > 5000) {
                            $fail('Setiap paragraf harus berisi teks maksimal 5000 karakter.');
                        }

                        return;
                    }

                    if (! is_array($value) || ! isset($value['type'])) {
                        $fail('Format blok konten berita tidak valid.');

                        return;
                    }

                    match ($value['type']) {
                        'html' => (is_string($value['html'] ?? null) && trim(strip_tags($value['html'], '<img>')) !== '')
                            ?: $fail('Isi berita wajib diisi.'),
                        'paragraph', 'heading' => (is_string($value['text'] ?? null) && trim($value['text']) !== '' && mb_strlen($value['text']) <= 5000)
                            ?: $fail('Blok teks/subjudul wajib diisi (maks. 5000 karakter).'),
                        'image' => (is_string($value['url'] ?? null) && trim($value['url']) !== '' && mb_strlen($value['url']) <= 2048)
                            ?: $fail('Blok gambar wajib memiliki gambar yang valid.'),
                        'list' => (is_array($value['items'] ?? null) && count(array_filter($value['items'], fn ($item) => is_string($item) && trim($item) !== '')) > 0)
                            ?: $fail('Blok daftar poin minimal berisi 1 item.'),
                        default => $fail('Tipe blok konten tidak dikenali.'),
                    };
                },
            ],
            'is_published' => ['boolean'],
        ]);
    }
}
