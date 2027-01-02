<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'light') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#0B3D91">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="BBP Academy">

        @fonts

        @php
            $ga4MeasurementId = trim((string) config('services.ga4.measurement_id', ''));
            $ga4ExcludeAdmin = (bool) config('services.ga4.exclude_admin', true);
            $siteName = 'Berkah Bina Prestasi Academy';
            $homeTitle = 'Berkah Bina Prestasi Academy - Kursus Komputer, Desain, IoT & Robotik di Bekasi';
            $homeDescription = 'Kursus Komputer, Desain Grafis, Pemrograman, IoT, dan Robotik bersertifikat di Tarumajaya, Bekasi. Program tatap muka untuk usia 9 tahun hingga dewasa dengan proyek akhir dan transkrip nilai resmi.';
            $homeOgDescription = 'Lembaga kursus dan pelatihan IT, Desain, IoT & Robotik resmi di Mutiara Gading City, Tarumajaya, Kabupaten Bekasi.';
            $isHome = request()->is('/');
            $isFaq = request()->is('faq');
            $landingContentService = ($isHome || $isFaq)
                ? app(\App\Services\LandingContentService::class)
                : null;
            $helpdeskPayload = $isHome
                ? ($landingContentService->getPublicContent()['sections']['helpdesk']['payload'] ?? [])
                : [];
            $rawPhone = (string) ($helpdeskPayload['whatsappUrl'] ?? $helpdeskPayload['phoneDisplay'] ?? '');
            $phoneDigits = preg_replace('/\D+/', '', $rawPhone) ?? '';
            if ($phoneDigits !== '' && str_starts_with($phoneDigits, '0')) {
                $phoneDigits = '62' . substr($phoneDigits, 1);
            }
            $schemaTelephone = $phoneDigits !== '' ? '+' . $phoneDigits : '';
            $schemaEmail = trim((string) ($helpdeskPayload['email'] ?? ''));
            $schemaAddress = trim((string) ($helpdeskPayload['address'] ?? ''));
            $homeSchema = [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebSite',
                        '@id' => 'https://bbpedu.com/#website',
                        'url' => 'https://bbpedu.com',
                        'name' => $siteName,
                        'alternateName' => ['BBP Academy', 'Berkah Bina Prestasi', 'BBP Edu'],
                        'publisher' => [
                            '@id' => 'https://bbpedu.com/#organization',
                        ],
                    ],
                    [
                        '@type' => 'EducationalOrganization',
                        '@id' => 'https://bbpedu.com/#organization',
                        'name' => $siteName,
                        'alternateName' => 'BBP Academy',
                        'url' => 'https://bbpedu.com',
                        'email' => $schemaEmail,
                        'telephone' => $schemaTelephone,
                        'description' => 'Lembaga kursus dan pelatihan resmi bidang Teknologi Informasi, Desain Grafis, Internet of Things (IoT), dan Robotik di Tarumajaya, Kabupaten Bekasi.',
                        'address' => [
                            '@type' => 'PostalAddress',
                            'streetAddress' => $schemaAddress,
                            'addressLocality' => 'Tarumajaya',
                            'addressRegion' => 'Kabupaten Bekasi, Jawa Barat',
                            'postalCode' => '17215',
                            'addressCountry' => 'ID',
                        ],
                        'areaServed' => [
                            'Tarumajaya',
                            'Kabupaten Bekasi',
                            'Bekasi Utara',
                            'Harapan Indah',
                        ],
                        'sameAs' => [
                            'https://www.instagram.com/bbpedu.official/',
                        ],
                    ],
                ],
            ];
            $faqItems = $isFaq
                ? ($landingContentService->getPublicContent()['sections']['faqs']['payload'] ?? [])
                : [];
            $faqSchema = ($isFaq && is_array($faqItems) && count($faqItems) > 0)
                ? [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    '@id' => 'https://bbpedu.com/faq#faq',
                    'mainEntity' => array_values(array_filter(array_map(
                        static function ($item): ?array {
                            if (! is_array($item)) {
                                return null;
                            }
                            $q = trim((string) ($item['question'] ?? ''));
                            $a = trim((string) ($item['answer'] ?? ''));
                            if ($q === '' || $a === '') {
                                return null;
                            }

                            return [
                                '@type' => 'Question',
                                'name' => $q,
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => $a,
                                ],
                            ];
                        },
                        $faqItems,
                    ))),
                ]
                : null;
        @endphp
        @if ($ga4MeasurementId !== '')
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4MeasurementId) }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                window.__GA4_CONFIG__ = {
                    measurementId: @json($ga4MeasurementId),
                    excludeAdmin: @json($ga4ExcludeAdmin),
                };
                gtag('js', new Date());
                gtag('config', @json($ga4MeasurementId), { send_page_view: false });
            </script>
        @endif

        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:locale" content="id_ID">
        @if ($isHome)
            <script type="application/ld+json">{!! json_encode($homeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
        @if ($isFaq && $faqSchema !== null)
            <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        <x-inertia::head>
            <title>{{ $homeTitle }}</title>
            <meta name="description" content="{{ $homeDescription }}">
            <meta property="og:type" content="website">
            <meta property="og:url" content="{{ $isHome ? 'https://bbpedu.com' : url()->current() }}">
            <meta property="og:title" content="{{ $homeTitle }}">
            <meta property="og:description" content="{{ $isHome ? $homeOgDescription : $homeDescription }}">
            <meta property="og:image" content="{{ asset('og-image.png') }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="{{ $homeTitle }}">
            <meta property="og:logo" content="{{ asset('logo-transparan.webp') }}">
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $homeTitle }}">
            <meta name="twitter:description" content="{{ $homeDescription }}">
            <meta name="twitter:image" content="{{ asset('og-image.png') }}">
            @if ($isHome)
                <link rel="canonical" href="https://bbpedu.com">
            @endif
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
