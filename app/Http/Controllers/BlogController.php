<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function show(
        string $slug,
        LandingContentService $landingContent,
        MediaStorageService $mediaStorage,
    ): Response {
        $publicContent = $landingContent->getPublicContent();
        $sections = $publicContent['sections'];

        $dbPost = BlogPost::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if ($dbPost) {
            $post = [
                'id' => $dbPost->slug,
                'slug' => $dbPost->slug,
                'category' => $dbPost->category,
                'title' => $dbPost->title,
                'date' => $dbPost->published_label,
                'summary' => $dbPost->summary,
                'coverUrl' => $mediaStorage->url($dbPost->cover_disk, $dbPost->cover_path, $dbPost->cover_url),
                'content' => $dbPost->content ?? [],
            ];

            $relatedPosts = BlogPost::query()
                ->where('is_published', true)
                ->where('id', '!=', $dbPost->id)
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->limit(3)
                ->get()
                ->map(fn (BlogPost $item): array => [
                    'id' => $item->slug,
                    'slug' => $item->slug,
                    'category' => $item->category,
                    'title' => $item->title,
                    'date' => $item->published_label,
                    'summary' => $item->summary,
                    'coverUrl' => $mediaStorage->url($item->cover_disk, $item->cover_path, $item->cover_url),
                    'content' => $item->content ?? [],
                ])
                ->all();
        } else {
            $fallbackPosts = $publicContent['blogPosts'] ?? [];
            $matched = collect($fallbackPosts)->firstWhere('id', $slug);
            abort_if(! $matched, 404);

            $post = [
                ...$matched,
                'slug' => $matched['id'],
            ];

            $relatedPosts = collect($fallbackPosts)
                ->reject(fn (array $item) => $item['id'] === $slug)
                ->take(3)
                ->values()
                ->all();
        }

        return Inertia::render('BeritaShow', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
            'brand' => $sections['brand']['payload'],
            'announcement' => $sections['announcement'],
            'helpdesk' => $sections['helpdesk']['payload'],
        ]);
    }
}
