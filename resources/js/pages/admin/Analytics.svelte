<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Analitik',
                href: '/admin/analytics',
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Activity from '@lucide/svelte/icons/activity';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import Eye from '@lucide/svelte/icons/eye';
    import Globe from '@lucide/svelte/icons/globe';
    import Laptop from '@lucide/svelte/icons/laptop';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import MousePointerClick from '@lucide/svelte/icons/mouse-pointer-click';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Smartphone from '@lucide/svelte/icons/smartphone';
    import Tablet from '@lucide/svelte/icons/tablet';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import AppHead from '@/components/AppHead.svelte';

    interface AnalyticsStatus {
        trackingConfigured: boolean;
        reportingConfigured: boolean;
        measurementId: string | null;
        propertyId: string | null;
        credentialsFound: boolean;
        serviceAccountEmail: string | null;
        excludeAdmin: boolean;
        cacheTtl: number;
    }

    interface AnalyticsOverview {
        activeUsers: number;
        newUsers: number;
        sessions: number;
        screenPageViews: number;
        averageSessionDuration: number;
        engagementRate: number;
        bounceRate: number;
    }

    interface DailyTrendItem {
        date: string;
        label: string;
        activeUsers: number;
        sessions: number;
        pageViews: number;
    }

    interface TopPageItem {
        path: string;
        title: string;
        views: number;
        users: number;
    }

    interface TrafficSourceItem {
        channel: string;
        sessions: number;
        users: number;
    }

    interface DeviceItem {
        device: string;
        users: number;
        sessions: number;
    }

    interface LocationItem {
        city: string;
        country: string;
        users: number;
        sessions: number;
    }

    interface AnalyticsReport {
        range: '7d' | '30d' | '90d';
        startDate: string;
        endDate: string;
        fetchedAt: string;
        fromCache: boolean;
        realtimeUsers: number | null;
        overview: AnalyticsOverview;
        dailyTrend: DailyTrendItem[];
        topPages: TopPageItem[];
        trafficSources: TrafficSourceItem[];
        devices: DeviceItem[];
        locations: LocationItem[];
    }

    let {
        status,
        range = '30d',
        report = null,
        error = null,
    }: {
        status: AnalyticsStatus;
        range?: '7d' | '30d' | '90d';
        report?: AnalyticsReport | null;
        error?: string | null;
    } = $props();

    type ChartMetric = 'pageViews' | 'sessions' | 'activeUsers';

    let chartMetric = $state<ChartMetric>('pageViews');
    let isLoading = $state(false);
    let hoveredIndex = $state<number | null>(null);

    const rangeOptions: Array<{ value: '7d' | '30d' | '90d'; label: string }> = [
        { value: '7d', label: '7 Hari' },
        { value: '30d', label: '30 Hari' },
        { value: '90d', label: '90 Hari' },
    ];

    const chartMetricOptions: Array<{ value: ChartMetric; label: string }> = [
        { value: 'pageViews', label: 'Tayangan' },
        { value: 'sessions', label: 'Sesi' },
        { value: 'activeUsers', label: 'Pengunjung' },
    ];

    const formatNumber = (value: number): string =>
        new Intl.NumberFormat('id-ID').format(value);

    const formatDuration = (seconds: number): string => {
        const total = Math.max(0, Math.round(seconds));
        const mins = Math.floor(total / 60);
        const secs = total % 60;
        if (mins === 0) {
            return `${secs} dtk`;
        }
        return `${mins}m ${secs}d`;
    };

    const formatTimestamp = (iso: string): string => {
        try {
            return new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(new Date(iso));
        } catch {
            return iso;
        }
    };

    const deviceLabel = (device: string): string => {
        switch (device.toLowerCase()) {
            case 'desktop':
                return 'Desktop';
            case 'mobile':
                return 'Mobile';
            case 'tablet':
                return 'Tablet';
            default:
                return device;
        }
    };

    const maxTrendValue = $derived.by(() => {
        if (!report || report.dailyTrend.length === 0) {
            return 1;
        }
        const values = report.dailyTrend.map((item) => item[chartMetric]);
        return Math.max(1, ...values);
    });

    const maxSourceSessions = $derived.by(() => {
        if (!report || report.trafficSources.length === 0) {
            return 1;
        }
        return Math.max(1, ...report.trafficSources.map((s) => s.sessions));
    });

    const totalDeviceUsers = $derived.by(() => {
        if (!report || report.devices.length === 0) {
            return 1;
        }
        return Math.max(
            1,
            report.devices.reduce((acc, item) => acc + item.users, 0),
        );
    });

    const labelStep = $derived.by(() => {
        const count = report?.dailyTrend.length ?? 0;
        if (count <= 10) return 1;
        if (count <= 31) return 5;
        return 14;
    });

    function switchRange(nextRange: '7d' | '30d' | '90d'): void {
        if (nextRange === range && !error) return;
        isLoading = true;
        router.get(
            '/admin/analytics',
            { range: nextRange },
            {
                preserveScroll: true,
                onFinish: () => {
                    isLoading = false;
                },
            },
        );
    }

    function refreshReport(): void {
        isLoading = true;
        router.get(
            '/admin/analytics',
            { range, refresh: 1 },
            {
                preserveScroll: true,
                onFinish: () => {
                    isLoading = false;
                },
            },
        );
    }
</script>

<AppHead title="Analitik Pengunjung" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <section
        class="rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm sm:p-6"
    >
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300"
                    >
                        <BarChart3 class="size-3.5" aria-hidden="true" />
                        Google Analytics 4 (Gratis)
                    </span>
                    {#if report && report.realtimeUsers !== null}
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-200"
                        >
                            <span
                                class="size-1.5 animate-pulse rounded-full bg-emerald-300"
                            ></span>
                            {formatNumber(report.realtimeUsers)} aktif sekarang
                        </span>
                    {/if}
                </div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                    Analitik Pengunjung
                </h1>
                <p class="max-w-2xl text-sm text-slate-200">
                    Pantau jumlah pengunjung, tayangan halaman, sumber trafik,
                    dan perangkat secara langsung dari Google Analytics 4 Data
                    API.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div
                    class="inline-flex rounded-lg border border-white/25 bg-white/10 p-0.5"
                    role="group"
                    aria-label="Rentang waktu analitik"
                >
                    {#each rangeOptions as option (option.value)}
                        <button
                            type="button"
                            onclick={() => switchRange(option.value)}
                            disabled={isLoading}
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:opacity-60 {range ===
                            option.value
                                ? 'bg-white text-[#0B3D91]'
                                : 'text-white/90 hover:bg-white/15'}"
                        >
                            {option.label}
                        </button>
                    {/each}
                </div>

                {#if status.reportingConfigured}
                    <button
                        type="button"
                        onclick={refreshReport}
                        disabled={isLoading}
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-white/35 bg-white/10 px-3 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:opacity-60"
                    >
                        <RefreshCw
                            class="size-3.5 {isLoading ? 'animate-spin' : ''}"
                            aria-hidden="true"
                        />
                        Segarkan
                    </button>
                {/if}
            </div>
        </div>
    </section>

    <section
        aria-label="Status koneksi Google Analytics"
        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
    >
        <div
            class="flex items-start gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
        >
            {#if status.trackingConfigured}
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400"
                    aria-hidden="true"
                />
            {:else}
                <XCircle
                    class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400"
                    aria-hidden="true"
                />
            {/if}
            <div class="min-w-0">
                <p class="text-sm font-semibold text-(--bbp-text)">
                    Tracking Frontend (gtag.js)
                </p>
                <p class="mt-0.5 truncate font-mono text-xs text-(--bbp-muted)">
                    {status.measurementId ?? 'GA4_MEASUREMENT_ID belum diisi'}
                </p>
                {#if status.excludeAdmin}
                    <p class="mt-1 text-[11px] text-(--bbp-muted)">
                        Halaman /admin/* dikecualikan dari tracking
                    </p>
                {/if}
            </div>
        </div>

        <div
            class="flex items-start gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
        >
            {#if status.propertyId}
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400"
                    aria-hidden="true"
                />
            {:else}
                <XCircle
                    class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400"
                    aria-hidden="true"
                />
            {/if}
            <div class="min-w-0">
                <p class="text-sm font-semibold text-(--bbp-text)">
                    GA4 Property ID
                </p>
                <p class="mt-0.5 truncate font-mono text-xs text-(--bbp-muted)">
                    {status.propertyId ?? 'GA4_PROPERTY_ID belum diisi'}
                </p>
            </div>
        </div>

        <div
            class="flex items-start gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:col-span-2 lg:col-span-1"
        >
            {#if status.credentialsFound}
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400"
                    aria-hidden="true"
                />
            {:else}
                <XCircle
                    class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400"
                    aria-hidden="true"
                />
            {/if}
            <div class="min-w-0">
                <p class="text-sm font-semibold text-(--bbp-text)">
                    Service Account API (Gratis)
                </p>
                <p class="mt-0.5 truncate font-mono text-xs text-(--bbp-muted)">
                    {status.serviceAccountEmail ??
                        'File JSON belum ditemukan'}
                </p>
            </div>
        </div>
    </section>

    {#if error}
        <section
            role="alert"
            class="flex items-start gap-3 rounded-xl border border-rose-300 bg-rose-50 p-4 text-rose-900 dark:border-rose-800 dark:bg-rose-950/35 dark:text-rose-200"
        >
            <AlertCircle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <div class="space-y-1">
                <p class="text-sm font-semibold">
                    Gagal memuat laporan dari Google Analytics Data API
                </p>
                <p class="text-xs leading-relaxed opacity-90">{error}</p>
            </div>
        </section>
    {/if}

    {#if !status.reportingConfigured}
        <section
            class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 sm:p-6"
        >
            <h2 class="text-base font-bold text-(--bbp-navy)">
                Panduan Setup Google Analytics 4 Gratis
            </h2>
            <p class="mt-1 text-sm text-(--bbp-muted)">
                Integrasi ini menggunakan Google Analytics 4 + Google Analytics
                Data API v1 (paket standar gratis, tanpa biaya berlangganan).
                Ikuti langkah singkat berikut untuk mulai menampilkan data:
            </p>

            <ol
                class="mt-4 space-y-3 text-sm text-(--bbp-text) list-decimal list-inside"
            >
                <li>
                    Buat properti <strong>Google Analytics 4</strong> gratis di
                    <span class="font-mono text-xs text-(--bbp-blue)"
                        >analytics.google.com</span
                    >, lalu salin <strong>Measurement ID</strong>
                    (<code class="rounded bg-(--bbp-bg) px-1.5 py-0.5 text-xs"
                        >G-XXXXXXXXXX</code
                    >) dan <strong>Property ID</strong> (angka di Admin →
                    Property Details).
                </li>
                <li>
                    Di <strong>Google Cloud Console</strong>, aktifkan
                    <strong>Google Analytics Data API</strong> (gratis), lalu
                    buat <strong>Service Account</strong> dan unduh file kunci
                    JSON-nya.
                </li>
                <li>
                    Simpan file JSON tersebut ke
                    <code class="rounded bg-(--bbp-bg) px-1.5 py-0.5 text-xs"
                        >storage/app/ga4-service-account.json</code
                    >
                    (sudah di-ignore oleh git).
                </li>
                <li>
                    Salin email Service Account (<code
                        class="rounded bg-(--bbp-bg) px-1.5 py-0.5 text-xs"
                        >client_email</code
                    >), lalu tambahkan sebagai <strong>Viewer</strong> di
                    <em>GA4 Admin → Property Access Management</em>.
                </li>
                <li>
                    Isi konfigurasi berikut di file
                    <code class="rounded bg-(--bbp-bg) px-1.5 py-0.5 text-xs"
                        >.env</code
                    >:
                </li>
            </ol>

            <pre
                class="mt-3 overflow-x-auto rounded-lg border border-(--bbp-border) bg-slate-950 p-4 text-xs leading-relaxed text-slate-100"><code
>GA4_MEASUREMENT_ID=G-XXXXXXXXXX
GA4_PROPERTY_ID=123456789
GA4_SERVICE_ACCOUNT_JSON=storage/app/ga4-service-account.json
GA4_CACHE_TTL=900
GA4_EXCLUDE_ADMIN=true</code></pre>
        </section>
    {:else if report}
        <section
            aria-label="Ringkasan metrik pengunjung"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Pengunjung Aktif
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#0B3D91]/10 text-[#0B3D91] dark:bg-sky-400/15 dark:text-sky-300"
                    >
                        <Users class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {formatNumber(report.overview.activeUsers)}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Total pengguna unik pada periode ini
                </p>
            </div>

            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Pengunjung Baru
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                    >
                        <UserPlus class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {formatNumber(report.overview.newUsers)}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Kunjungan pertama kali ke website
                </p>
            </div>

            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Total Sesi
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-500/15 text-sky-700 dark:text-sky-300"
                    >
                        <Activity class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {formatNumber(report.overview.sessions)}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Bounce rate: {report.overview.bounceRate}%
                </p>
            </div>

            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Tayangan Halaman
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300"
                    >
                        <Eye class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {formatNumber(report.overview.screenPageViews)}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Total halaman yang dibuka pengunjung
                </p>
            </div>

            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Rata-rata Durasi Sesi
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-500/15 text-indigo-700 dark:text-indigo-300"
                    >
                        <Clock class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {formatDuration(report.overview.averageSessionDuration)}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Lama kunjungan rata-rata per sesi
                </p>
            </div>

            <div
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Engagement Rate
                    </p>
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-teal-500/15 text-teal-700 dark:text-teal-300"
                    >
                        <MousePointerClick
                            class="size-4"
                            aria-hidden="true"
                        />
                    </div>
                </div>
                <p
                    class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums"
                >
                    {report.overview.engagementRate}%
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Persentase sesi yang aktif berinteraksi
                </p>
            </div>
        </section>

        <section
            class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-base font-bold text-(--bbp-navy)">
                        Tren Harian
                    </h2>
                    <p class="text-xs text-(--bbp-muted)">
                        Diperbarui {formatTimestamp(report.fetchedAt)}
                        {#if report.fromCache}
                            · dari cache
                        {/if}
                    </p>
                </div>

                <div
                    class="inline-flex w-fit rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-0.5"
                >
                    {#each chartMetricOptions as metric (metric.value)}
                        <button
                            type="button"
                            onclick={() => (chartMetric = metric.value)}
                            class="rounded-md px-3 py-1 text-xs font-semibold transition-colors {chartMetric ===
                            metric.value
                                ? 'bg-[#0B3D91] text-white'
                                : 'text-(--bbp-muted) hover:text-(--bbp-text)'}"
                        >
                            {metric.label}
                        </button>
                    {/each}
                </div>
            </div>

            {#if report.dailyTrend.length === 0}
                <div
                    class="py-12 text-center text-sm text-(--bbp-muted)"
                >
                    Belum ada data trafik untuk periode ini.
                </div>
            {:else}
                <div class="mt-6">
                    <div
                        class="relative flex h-56 items-end gap-1 border-b border-(--bbp-border) pb-1"
                        role="img"
                        aria-label="Grafik tren harian analitik pengunjung"
                    >
                        {#each report.dailyTrend as item, index (item.date)}
                            {@const value = item[chartMetric]}
                            {@const heightPercent = Math.max(
                                value > 0 ? 4 : 1,
                                Math.round((value / maxTrendValue) * 100),
                            )}
                            <div
                                class="group relative flex h-full flex-1 flex-col items-center justify-end"
                                onmouseenter={() => (hoveredIndex = index)}
                                onmouseleave={() => (hoveredIndex = null)}
                                role="presentation"
                            >
                                {#if hoveredIndex === index}
                                    <div
                                        class="pointer-events-none absolute -top-1 z-10 -translate-y-full whitespace-nowrap rounded-md border border-(--bbp-border) bg-slate-900 px-2 py-1 text-[11px] font-medium text-white shadow-md"
                                    >
                                        <p>{item.label}</p>
                                        <p class="tabular-nums text-amber-300">
                                            {formatNumber(value)}
                                            {chartMetric === 'pageViews'
                                                ? 'tayangan'
                                                : chartMetric === 'sessions'
                                                  ? 'sesi'
                                                  : 'pengunjung'}
                                        </p>
                                    </div>
                                {/if}
                                <div
                                    class="w-full max-w-8 rounded-t transition-colors {value >
                                    0
                                        ? 'bg-linear-to-t from-[#0B3D91] to-sky-500 group-hover:from-amber-600 group-hover:to-amber-400'
                                        : 'bg-(--bbp-border)/60'}"
                                    style="height: {heightPercent}%"
                                ></div>
                            </div>
                        {/each}
                    </div>
                    <div class="mt-2 flex items-center gap-1">
                        {#each report.dailyTrend as item, index (item.date)}
                            <div
                                class="flex-1 text-center text-[10px] text-(--bbp-muted) tabular-nums"
                            >
                                {#if index % labelStep === 0 || index === report.dailyTrend.length - 1}
                                    {item.label}
                                {/if}
                            </div>
                        {/each}
                    </div>
                </div>
            {/if}
        </section>

        <div class="grid gap-5 lg:grid-cols-12">
            <section
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) lg:col-span-7"
            >
                <div
                    class="border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                >
                    <h2 class="text-base font-bold text-(--bbp-navy)">
                        Halaman Terpopuler
                    </h2>
                    <p class="text-xs text-(--bbp-muted)">
                        10 halaman dengan tayangan tertinggi
                    </p>
                </div>

                {#if report.topPages.length === 0}
                    <div class="px-5 py-10 text-center text-sm text-(--bbp-muted)">
                        Belum ada data halaman.
                    </div>
                {:else}
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b border-(--bbp-border) bg-(--bbp-bg) text-xs font-semibold text-(--bbp-muted)"
                            >
                                <tr>
                                    <th class="px-4 py-2.5 sm:px-5">Halaman</th>
                                    <th class="px-3 py-2.5 text-right">
                                        Tayangan
                                    </th>
                                    <th class="px-4 py-2.5 text-right sm:px-5">
                                        Pengunjung
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-(--bbp-border)/70">
                                {#each report.topPages as pageItem (pageItem.path + pageItem.title)}
                                    <tr class="hover:bg-(--bbp-bg)/60">
                                        <td class="px-4 py-3 sm:px-5">
                                            <p
                                                class="line-clamp-1 font-medium text-(--bbp-text)"
                                            >
                                                {pageItem.title}
                                            </p>
                                            <p
                                                class="truncate font-mono text-xs text-(--bbp-muted)"
                                            >
                                                {pageItem.path}
                                            </p>
                                        </td>
                                        <td
                                            class="px-3 py-3 text-right font-semibold text-(--bbp-text) tabular-nums"
                                        >
                                            {formatNumber(pageItem.views)}
                                        </td>
                                        <td
                                            class="px-4 py-3 text-right text-(--bbp-muted) tabular-nums sm:px-5"
                                        >
                                            {formatNumber(pageItem.users)}
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                {/if}
            </section>

            <div class="flex flex-col gap-5 lg:col-span-5">
                <section
                    class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface)"
                >
                    <div
                        class="flex items-center gap-2 border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                    >
                        <Globe
                            class="size-4 text-(--bbp-navy)"
                            aria-hidden="true"
                        />
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Sumber Trafik
                        </h2>
                    </div>

                    {#if report.trafficSources.length === 0}
                        <div
                            class="px-5 py-8 text-center text-sm text-(--bbp-muted)"
                        >
                            Belum ada data sumber trafik.
                        </div>
                    {:else}
                        <div class="space-y-3 p-4 sm:p-5">
                            {#each report.trafficSources as source (source.channel)}
                                {@const widthPercent = Math.max(
                                    4,
                                    Math.round(
                                        (source.sessions / maxSourceSessions) *
                                            100,
                                    ),
                                )}
                                <div class="space-y-1">
                                    <div
                                        class="flex items-center justify-between text-xs"
                                    >
                                        <span
                                            class="font-semibold text-(--bbp-text)"
                                        >
                                            {source.channel}
                                        </span>
                                        <span
                                            class="text-(--bbp-muted) tabular-nums"
                                        >
                                            {formatNumber(source.sessions)} sesi
                                        </span>
                                    </div>
                                    <div
                                        class="h-2 overflow-hidden rounded-full bg-(--bbp-bg)"
                                    >
                                        <div
                                            class="h-full rounded-full bg-[#0B3D91] dark:bg-sky-400"
                                            style="width: {widthPercent}%"
                                        ></div>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </section>

                <section
                    class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface)"
                >
                    <div
                        class="border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                    >
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Perangkat
                        </h2>
                    </div>

                    {#if report.devices.length === 0}
                        <div
                            class="px-5 py-8 text-center text-sm text-(--bbp-muted)"
                        >
                            Belum ada data perangkat.
                        </div>
                    {:else}
                        <div class="divide-y divide-(--bbp-border)/70">
                            {#each report.devices as item (item.device)}
                                {@const pct = Math.round(
                                    (item.users / totalDeviceUsers) * 100,
                                )}
                                <div
                                    class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5"
                                >
                                    <div class="flex items-center gap-2.5">
                                        {#if item.device.toLowerCase() === 'mobile'}
                                            <Smartphone
                                                class="size-4 text-(--bbp-navy)"
                                                aria-hidden="true"
                                            />
                                        {:else if item.device.toLowerCase() === 'tablet'}
                                            <Tablet
                                                class="size-4 text-(--bbp-navy)"
                                                aria-hidden="true"
                                            />
                                        {:else}
                                            <Laptop
                                                class="size-4 text-(--bbp-navy)"
                                                aria-hidden="true"
                                            />
                                        {/if}
                                        <span
                                            class="text-sm font-medium text-(--bbp-text)"
                                        >
                                            {deviceLabel(item.device)}
                                        </span>
                                    </div>
                                    <div class="text-right tabular-nums">
                                        <span
                                            class="text-sm font-semibold text-(--bbp-text)"
                                        >
                                            {pct}%
                                        </span>
                                        <span
                                            class="ml-1.5 text-xs text-(--bbp-muted)"
                                        >
                                            ({formatNumber(item.users)})
                                        </span>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </section>

                <section
                    class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface)"
                >
                    <div
                        class="flex items-center gap-2 border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                    >
                        <MapPin
                            class="size-4 text-(--bbp-navy)"
                            aria-hidden="true"
                        />
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Lokasi Teratas
                        </h2>
                    </div>

                    {#if report.locations.length === 0}
                        <div
                            class="px-5 py-8 text-center text-sm text-(--bbp-muted)"
                        >
                            Belum ada data lokasi.
                        </div>
                    {:else}
                        <ul class="divide-y divide-(--bbp-border)/70">
                            {#each report.locations as loc (loc.city + loc.country)}
                                <li
                                    class="flex items-center justify-between gap-2 px-4 py-2.5 sm:px-5"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-medium text-(--bbp-text)"
                                        >
                                            {loc.city}
                                        </p>
                                        <p class="text-xs text-(--bbp-muted)">
                                            {loc.country}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 text-sm font-semibold text-(--bbp-text) tabular-nums"
                                    >
                                        {formatNumber(loc.users)}
                                    </span>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </section>
            </div>
        </div>
    {/if}
</div>
