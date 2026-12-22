<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\CourseClass;
use App\Models\LandingSection;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LandingContentService
{
    public const CACHE_KEY = 'landing.content';

    /**
     * Default local cover images mapped by class slug (imported from raw/).
     *
     * @var array<string, string>
     */
    private const DEFAULT_COVERS = [
        'office' => '/images/covers/class-office.jpg',
        'desain' => '/images/covers/class-canva.jpg',
        'canva' => '/images/covers/class-canva.jpg',
        'iot' => '/images/covers/class-iot.jpg',
        'robotik' => '/images/covers/class-robotik.jpg',
    ];

    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    /**
     * Get the complete landing page payload with cache and config fallback.
     *
     * @return array<string, mixed>
     */
    public function getPublicContent(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $defaults = config('landing_defaults');
            $sections = $this->resolveSections($defaults['sections']);
            $classes = $this->resolveClasses($defaults['classes']);
            $blogPosts = $this->resolveBlogPosts($defaults['blog_posts']);

            return [
                'sections' => $sections,
                'packages' => $classes['packages'],
                'curricula' => $classes['curricula'],
                'schedules' => $classes['schedules'],
                'blogPosts' => $blogPosts,
            ];
        });
    }

    /**
     * Get raw section records for the Admin CMS editor.
     *
     * @return array<string, array{key: string, payload: mixed, is_visible: bool, updated_at: string|null}>
     */
    public function getAdminSections(): array
    {
        $defaults = config('landing_defaults.sections', []);
        $stored = Schema::hasTable('landing_sections')
            ? LandingSection::query()->get()->keyBy('key')
            : collect();

        $result = [];
        foreach ($defaults as $key => $defaultPayload) {
            $record = $stored->get($key);
            $result[$key] = [
                'key' => $key,
                'payload' => $record?->payload ?? $defaultPayload,
                'is_visible' => $record ? $record->is_visible : true,
                'updated_at' => $record?->updated_at?->toIso8601String(),
            ];
        }

        return $result;
    }

    public function updateSection(string $key, mixed $payload, bool $isVisible, User $admin): void
    {
        $oldPayload = LandingSection::query()->where('key', $key)->first()?->payload;

        LandingSection::query()->updateOrCreate(
            ['key' => $key],
            [
                'payload' => $payload,
                'is_visible' => $isVisible,
                'updated_by' => $admin->id,
            ],
        );

        $this->cleanupRemovedMedia($oldPayload, $payload);
        $this->forgetCache();
    }

    public function resetSection(string $key, User $admin): void
    {
        $defaultPayload = config("landing_defaults.sections.{$key}");

        if ($defaultPayload === null) {
            return;
        }

        $oldPayload = LandingSection::query()->where('key', $key)->first()?->payload;

        LandingSection::query()->updateOrCreate(
            ['key' => $key],
            [
                'payload' => $defaultPayload,
                'is_visible' => true,
                'updated_by' => $admin->id,
            ],
        );

        $this->cleanupRemovedMedia($oldPayload, $defaultPayload);
        $this->forgetCache();
    }

    private function cleanupRemovedMedia(mixed $oldPayload, mixed $newPayload): void
    {
        $oldPaths = $this->extractManagedMediaPaths($oldPayload);
        if ($oldPaths === []) {
            return;
        }

        $newPaths = $this->extractManagedMediaPaths($newPayload);
        $removedPaths = array_diff($oldPaths, $newPaths);

        foreach ($removedPaths as $path) {
            $this->mediaStorage->delete(null, $path);
        }
    }

    /**
     * @return array<int, string>
     */
    private function extractManagedMediaPaths(mixed $payload): array
    {
        $paths = [];

        $walk = function (mixed $node) use (&$walk, &$paths): void {
            if (is_string($node)) {
                $managed = $this->mediaStorage->extractManagedPath($node, 'landing/');
                if ($managed !== null) {
                    $paths[$managed] = $managed;
                }

                return;
            }

            if (is_array($node)) {
                foreach ($node as $value) {
                    $walk($value);
                }
            }
        };

        $walk($payload);

        return array_values($paths);
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>  $defaultSections
     * @return array<string, array{payload: mixed, is_visible: bool}>
     */
    private function resolveSections(array $defaultSections): array
    {
        $stored = Schema::hasTable('landing_sections')
            ? LandingSection::query()->get()->keyBy('key')
            : collect();

        $resolved = [];
        foreach ($defaultSections as $key => $defaultPayload) {
            $record = $stored->get($key);
            $resolved[$key] = [
                'payload' => $record?->payload ?? $defaultPayload,
                'is_visible' => $record ? $record->is_visible : true,
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<int, array<string, mixed>>  $defaultClasses
     * @return array{packages: array<int, array<string, mixed>>, curricula: array<int, array<string, mixed>>, schedules: array<int, array<string, mixed>>}
     */
    private function resolveClasses(array $defaultClasses): array
    {
        if (! Schema::hasTable('course_classes')) {
            return $this->mapDefaultClasses($defaultClasses);
        }

        $classes = CourseClass::query()
            ->where('is_active', true)
            ->with(['materials', 'schedules' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            return $this->mapDefaultClasses($defaultClasses);
        }

        $packages = [];
        $curricula = [];
        $schedules = [];

        foreach ($classes as $class) {
            $tuitionTotal = $class->package_fee;
            $totalFee = $tuitionTotal + $class->registration_fee;

            $packages[] = [
                'id' => $class->slug,
                'name' => str_starts_with(strtolower($class->name), 'paket')
                    ? $class->name
                    : 'Paket '.$class->name,
                'category' => $class->category,
                'sessions' => $class->total_meetings,
                'perSessionFee' => $this->formatRupiah($class->per_meeting_fee),
                'tuitionTotal' => $this->formatRupiah($tuitionTotal),
                'registrationFee' => $this->formatRupiah($class->registration_fee),
                'totalFee' => $this->formatRupiah($totalFee),
                'discountNote' => $class->package_discount_note,
                'quota' => $class->quota,
                'hasFinalProject' => $class->has_final_project,
                'summary' => $class->summary,
                'coverUrl' => $this->resolveClassCover($class),
                'outputs' => $class->outputs ?? [],
                'featured' => $class->is_recommended_package,
            ];

            $curricula[] = [
                'id' => $class->slug,
                'label' => $class->name,
                'subtitle' => $class->total_meetings.' Pertemuan Praktik',
                'passingScore' => $class->passing_score,
                'hasFinalProject' => $class->has_final_project,
                'finalProjectBrief' => $class->final_project_brief,
                'coverUrl' => $this->resolveClassCover($class),
                'documents' => $class->graduation_documents ?? [],
                'topics' => $class->materials->map(fn ($m, int $index): array => [
                    'meeting' => $m->meeting_label,
                    'title' => $m->title,
                    'targets' => $m->targets ?? [],
                    'deliverable' => $m->deliverable,
                    'coverUrl' => $this->resolveMaterialCover($m, $class, $index),
                    'hasAssignment' => $m->has_assignment,
                    'isFinalProject' => $m->is_final_project,
                ])->all(),
            ];

            foreach ($class->schedules as $schedule) {
                $schedules[] = [
                    'id' => $class->slug,
                    'course' => $class->name,
                    'session1Day' => $schedule->session1_day,
                    'session1Slots' => $schedule->session1_slots ?? [],
                    'session2Day' => $schedule->session2_day,
                    'session2Time' => $schedule->session2_time,
                ];
            }
        }

        return [
            'packages' => $packages,
            'curricula' => $curricula,
            'schedules' => $schedules,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $defaultClasses
     * @return array{packages: array<int, array<string, mixed>>, curricula: array<int, array<string, mixed>>, schedules: array<int, array<string, mixed>>}
     */
    private function mapDefaultClasses(array $defaultClasses): array
    {
        $packages = [];
        $curricula = [];
        $schedules = [];

        foreach ($defaultClasses as $class) {
            $tuitionTotal = (int) $class['package_fee'];
            $totalFee = $tuitionTotal + (int) $class['registration_fee'];

            $packages[] = [
                'id' => $class['slug'],
                'name' => 'Paket '.$class['name'],
                'category' => $class['category'],
                'sessions' => $class['total_meetings'],
                'perSessionFee' => $this->formatRupiah((int) $class['per_meeting_fee']),
                'tuitionTotal' => $this->formatRupiah($tuitionTotal),
                'registrationFee' => $this->formatRupiah((int) $class['registration_fee']),
                'totalFee' => $this->formatRupiah($totalFee),
                'discountNote' => $class['package_discount_note'],
                'quota' => $class['quota'],
                'hasFinalProject' => $class['has_final_project'],
                'summary' => $class['summary'],
                'coverUrl' => $class['cover_url'] ?? (self::DEFAULT_COVERS[$class['slug']] ?? null),
                'outputs' => $class['outputs'],
                'featured' => $class['is_recommended_package'],
            ];

            $curricula[] = [
                'id' => $class['slug'],
                'label' => $class['name'],
                'subtitle' => $class['total_meetings'].' Pertemuan Praktik',
                'passingScore' => $class['passing_score'],
                'hasFinalProject' => $class['has_final_project'],
                'finalProjectBrief' => $class['final_project_brief'],
                'coverUrl' => $class['cover_url'] ?? (self::DEFAULT_COVERS[$class['slug']] ?? null),
                'documents' => $class['graduation_documents'],
                'topics' => array_map(fn (array $m, int $index): array => [
                    'meeting' => $m['meeting_label'],
                    'title' => $m['title'],
                    'targets' => $m['targets'],
                    'deliverable' => $m['deliverable'],
                    'coverUrl' => $m['cover_url'] ?? ($index === 0 ? ($class['cover_url'] ?? (self::DEFAULT_COVERS[$class['slug']] ?? null)) : null),
                    'hasAssignment' => $m['has_assignment'],
                    'isFinalProject' => $m['is_final_project'],
                ], $class['materials'], array_keys($class['materials'])),
            ];

            $schedules[] = [
                'id' => $class['slug'],
                'course' => $class['name'],
                'session1Day' => $class['schedule']['session1_day'],
                'session1Slots' => $class['schedule']['session1_slots'],
                'session2Day' => $class['schedule']['session2_day'],
                'session2Time' => $class['schedule']['session2_time'],
            ];
        }

        return [
            'packages' => $packages,
            'curricula' => $curricula,
            'schedules' => $schedules,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $defaultPosts
     * @return array<int, array<string, mixed>>
     */
    private function resolveBlogPosts(array $defaultPosts): array
    {
        if (! Schema::hasTable('blog_posts')) {
            return $this->mapDefaultPosts($defaultPosts);
        }

        $posts = BlogPost::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        if ($posts->isEmpty()) {
            return $this->mapDefaultPosts($defaultPosts);
        }

        return $posts->map(fn (BlogPost $post): array => [
            'id' => $post->slug,
            'category' => $post->category,
            'title' => $post->title,
            'date' => $post->published_label,
            'summary' => $post->summary,
            'coverUrl' => $this->mediaStorage->url($post->cover_disk, $post->cover_path, $post->cover_url),
            'content' => $post->content ?? [],
        ])->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $defaultPosts
     * @return array<int, array<string, mixed>>
     */
    private function mapDefaultPosts(array $defaultPosts): array
    {
        return array_map(fn (array $post): array => [
            'id' => $post['slug'],
            'category' => $post['category'],
            'title' => $post['title'],
            'date' => $post['published_label'],
            'summary' => $post['summary'],
            'coverUrl' => $post['cover_url'] ?? null,
            'content' => $post['content'],
        ], $defaultPosts);
    }

    private function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function resolveClassCover(CourseClass $class): ?string
    {
        $resolved = $this->mediaStorage->url($class->cover_disk, $class->cover_path, $class->cover_url);

        if ($resolved !== null) {
            return $resolved;
        }

        return self::DEFAULT_COVERS[$class->slug] ?? null;
    }

    private function resolveMaterialCover(\App\Models\CourseMaterial $material, CourseClass $class, int $index): ?string
    {
        $resolved = $this->mediaStorage->url($material->cover_disk, $material->cover_path, $material->cover_url);

        if ($resolved !== null) {
            return $resolved;
        }

        if ($index === 0) {
            return $this->resolveClassCover($class);
        }

        return null;
    }
}
