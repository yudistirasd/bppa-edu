<?php

namespace App\Http\Middleware;

use App\Services\LandingContentService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * The paths that should be excluded from server-side rendering.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = [
        'login',
        'admin/*',
        'peserta/*',
        'dashboard',
        'dashboard/*',
        'settings/*',
        'forgot-password',
        'reset-password/*',
        'user/*',
        'auth/*',
    ];

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'appVersion' => config('app.version', '1.0.0'),
            'brand' => fn () => app(LandingContentService::class)->getPublicContent()['sections']['brand']['payload'] ?? null,
            'auth' => [
                'user' => function () use ($request) {
                    $user = $request->user();
                    if (! $user) {
                        return null;
                    }

                    $user->loadMissing('participantProfile:id,user_id,photo_path,updated_at');
                    $avatar = $user->participantProfile?->photo_path
                        ? route('participant-photos.show', $user).'?v='.($user->participantProfile->updated_at?->timestamp ?? '')
                        : null;

                    return [
                        ...$user->toArray(),
                        'avatar' => $avatar,
                    ];
                },
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'webpush' => fn () => $request->user()
                ? [
                    'enabled' => filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key')),
                    'publicKey' => config('services.webpush.public_key'),
                ]
                : null,
        ];
    }
}
