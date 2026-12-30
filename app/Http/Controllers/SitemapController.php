<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Services\LandingContentService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(LandingContentService $landingContent): Response
    {
        $content = $landingContent->getPublicContent();

        $urls = [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('classes.index'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('schedules.index'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('about.index'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => route('berita.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('faq.index'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('privacy.index'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('terms.index'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        $classSlugs = collect($content['packages'] ?? [])
            ->pluck('id')
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique();

        foreach ($classSlugs as $slug) {
            $urls[] = [
                'loc' => route('classes.show', $slug),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        $blogAdded = false;
        if (Schema::hasTable('blog_posts')) {
            $posts = BlogPost::query()
                ->where('is_published', true)
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->get(['slug', 'updated_at', 'published_at']);

            foreach ($posts as $post) {
                $blogAdded = true;
                $lastmod = $post->updated_at ?? $post->published_at;
                $entry = [
                    'loc' => route('berita.show', $post->slug),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
                if ($lastmod !== null) {
                    $entry['lastmod'] = $lastmod->toAtomString();
                }
                $urls[] = $entry;
            }
        }

        if (! $blogAdded) {
            $fallbackSlugs = collect($content['blogPosts'] ?? [])
                ->pluck('id')
                ->filter(fn ($id) => is_string($id) && $id !== '')
                ->unique();

            foreach ($fallbackSlugs as $slug) {
                $urls[] = [
                    'loc' => route('berita.show', $slug),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
