<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function index(): Response
    {
        $posts = BlogPost::query()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('admin/BlogManager', [
            'posts' => $posts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);

        BlogPost::query()->create([
            'slug' => $this->generateUniqueSlug($validated['title']),
            'category' => $validated['category'],
            'title' => $validated['title'],
            'published_label' => $validated['published_label'],
            'published_at' => now(),
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'author_id' => $request->user()?->id,
        ]);

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artikel blog berhasil ditambahkan.']);

        return back()->with('success', 'Artikel blog berhasil ditambahkan.');
    }

    public function update(Request $request, BlogPost $blogPost): RedirectResponse
    {
        $validated = $this->validatePost($request);

        $blogPost->update([
            'slug' => $blogPost->slug ?: $this->generateUniqueSlug($validated['title'], $blogPost->id),
            'category' => $validated['category'],
            'title' => $validated['title'],
            'published_label' => $validated['published_label'],
            'summary' => $validated['summary'],
            'content' => $validated['content'],
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artikel blog berhasil diperbarui.']);

        return back()->with('success', 'Artikel blog berhasil diperbarui.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $blogPost->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artikel blog berhasil dihapus.']);

        return back()->with('success', 'Artikel blog berhasil dihapus.');
    }

    private function generateUniqueSlug(string $title, ?string $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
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
            'content' => ['required', 'array', 'min:1'],
            'content.*' => ['required', 'string', 'max:5000'],
            'is_published' => ['boolean'],
        ]);
    }
}
