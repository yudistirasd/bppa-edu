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

        @fonts

        @php
            $ga4MeasurementId = trim((string) config('services.ga4.measurement_id', ''));
            $ga4ExcludeAdmin = (bool) config('services.ga4.exclude_admin', true);
            $configuredAppName = trim((string) config('app.name', ''));
            $siteName = $configuredAppName !== '' && $configuredAppName !== 'Laravel'
                ? $configuredAppName
                : 'BBP Academy';
            $websiteSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $siteName,
                'alternateName' => ['Berkah Bina Prestasi Academy', 'BBP Edu'],
                'url' => rtrim(url('/'), '/') . '/',
            ];
            $organizationSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'EducationalOrganization',
                'name' => 'Berkah Bina Prestasi Academy',
                'alternateName' => $siteName,
                'url' => rtrim(url('/'), '/') . '/',
                'logo' => asset('logo-transparan.webp'),
            ];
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

        <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        <script type="application/ld+json">{!! json_encode($organizationSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        <x-inertia::head>
            <title>BBP Academy - Kursus IT, Desain, IoT &amp; Robotik Terbaik</title>
            <meta name="description" content="Berkah Bina Prestasi Academy - Program kursus IT, desain, IoT, dan robotik dengan modul lengkap, proyek akhir, sertifikat, dan transkrip nilai.">
            <meta property="og:site_name" content="{{ $siteName }}">
            <meta property="og:type" content="website">
            <meta property="og:url" content="{{ url()->current() }}">
            <meta property="og:title" content="BBP Academy - Kursus IT, Desain, IoT &amp; Robotik Terbaik">
            <meta property="og:description" content="Berkah Bina Prestasi Academy - Program kursus IT, desain, IoT, dan robotik dengan modul lengkap, proyek akhir, sertifikat, dan transkrip nilai.">
            <meta property="og:image" content="{{ asset('og-image.png') }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="BBP Academy - Kursus IT, Desain, IoT &amp; Robotik. Daftar Sekarang.">
            <meta property="og:logo" content="{{ asset('logo-transparan.webp') }}">
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="BBP Academy - Kursus IT, Desain, IoT &amp; Robotik Terbaik">
            <meta name="twitter:description" content="Berkah Bina Prestasi Academy - Program kursus IT, desain, IoT, dan robotik dengan modul lengkap, proyek akhir, sertifikat, dan transkrip nilai.">
            <meta name="twitter:image" content="{{ asset('og-image.png') }}">
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
