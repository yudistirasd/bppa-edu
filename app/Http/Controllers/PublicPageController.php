<?php

namespace App\Http\Controllers;

use App\Services\LandingContentService;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function home(): Response
    {
        return Inertia::render('Welcome', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function classes(): Response
    {
        return Inertia::render('public/Classes', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function classDetail(string $slug): Response
    {
        $content = $this->landingContent->getPublicContent();
        $pkg = collect($content['packages'] ?? [])->firstWhere('id', $slug);
        $curriculum = collect($content['curricula'] ?? [])->firstWhere('id', $slug);
        $schedules = collect($content['schedules'] ?? [])->where('id', $slug)->values()->all();

        abort_if(! $pkg && ! $curriculum, 404);

        return Inertia::render('public/ClassDetail', [
            'landingContent' => $content,
            'coursePackage' => $pkg,
            'curriculum' => $curriculum,
            'courseSchedules' => $schedules,
        ]);
    }

    public function schedules(): Response
    {
        return Inertia::render('public/Schedules', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('public/About', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function blog(): Response
    {
        return Inertia::render('public/BeritaIndex', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function faq(): Response
    {
        return Inertia::render('public/Faq', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function privacyPolicy(): Response
    {
        return Inertia::render('public/PrivacyPolicy', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }

    public function termsOfService(): Response
    {
        return Inertia::render('public/TermsOfService', [
            'landingContent' => $this->landingContent->getPublicContent(),
        ]);
    }
}
