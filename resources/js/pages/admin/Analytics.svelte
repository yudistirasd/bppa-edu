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
    import ArrowDown from '@lucide/svelte/icons/arrow-down';
    import ArrowUp from '@lucide/svelte/icons/arrow-up';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import Clock from '@lucide/svelte/icons/clock';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Eye from '@lucide/svelte/icons/eye';
    import Globe from '@lucide/svelte/icons/globe';
    import Laptop from '@lucide/svelte/icons/laptop';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import MousePointerClick from '@lucide/svelte/icons/mouse-pointer-click';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Search from '@lucide/svelte/icons/search';
    import Smartphone from '@lucide/svelte/icons/smartphone';
    import Tablet from '@lucide/svelte/icons/tablet';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';

    type RangeKey = '7d' | '14d' | '30d';
    type ChartMetric = 'pageViews' | 'sessions' | 'activeUsers';
    type PageSortKey = 'views' | 'users';
    type SortDirection = 'asc' | 'desc';

    interface AnalyticsStatus {
        trackingConfigured: boolean;
        reportingConfigured: boolean;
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
        range: RangeKey;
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
        range = '7d',
        report = null,
        error = null,
    }: {
        status: AnalyticsStatus;
        range?: RangeKey;
        report?: AnalyticsReport | null;
        error?: string | null;
    } = $props();

    let chartMetric = $state<ChartMetric>('pageViews');
    let isLoading = $state(false);
    let hoveredIndex = $state<number | null>(null);
    let selectedIndex = $state<number | null>(null);
    let pageSearch = $state('');
    let pageSortKey = $state<PageSortKey>('views');
    let pageSortDir = $state<SortDirection>('desc');
    let selectedDevice = $state<string | null>(null);

    const rangeOptions: Array<{ value: RangeKey; label: string }> = [
        { value: '7d', label: '7 Hari' },
        { value: '14d', label: '14 Hari' },
        { value: '30d', label: '30 Hari' },
    ];

    const chartMetricOptions: Array<{
        value: ChartMetric;
        label: string;
        unit: string;
    }> = [
        { value: 'pageViews', label: 'Tayangan', unit: 'tayangan' },
        { value: 'sessions', label: 'Sesi', unit: 'sesi' },
        { value: 'activeUsers', label: 'Pengunjung', unit: 'pengunjung' },
    ];

    const deviceColors: Record<string, string> = {
        mobile: 'bg-[#0B3D91] dark:bg-sky-400',
        desktop: 'bg-emerald-500 dark:bg-emerald-400',
        tablet: 'bg-amber-500 dark:bg-amber-400',
    };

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

    const formatFullDate = (rawDate: string): string => {
        if (rawDate.length !== 8) return rawDate;
        const year = Number(rawDate.slice(0, 4));
        const month = Number(rawDate.slice(4, 6)) - 1;
        const day = Number(rawDate.slice(6, 8));
        try {
            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            }).format(new Date(year, month, day));
        } catch {
            return rawDate;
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

    const deviceColorClass = (device: string): string =>
        deviceColors[device.toLowerCase()] ?? 'bg-slate-400 dark:bg-slate-500';

    const activeMetricMeta = $derived(
        chartMetricOptions.find((m) => m.value === chartMetric) ??
            chartMetricOptions[0],
    );

    const maxTrendValue = $derived.by(() => {
        if (!report || report.dailyTrend.length === 0) {
            return 1;
        }
        const values = report.dailyTrend.map((item) => item[chartMetric]);
        return Math.max(1, ...values);
    });

    const trendTotal = $derived.by(() => {
        if (!report || report.dailyTrend.length === 0) {
            return 0;
        }
        return report.dailyTrend.reduce(
            (sum, item) => sum + item[chartMetric],
            0,
        );
    });

    const trendAverage = $derived.by(() => {
        if (!report || report.dailyTrend.length === 0) {
            return 0;
        }
        return Math.round(trendTotal / report.dailyTrend.length);
    });

    const activeDay = $derived.by(() => {
        if (!report || report.dailyTrend.length === 0) {
            return null;
        }
        const idx = hoveredIndex ?? selectedIndex;
        if (idx === null || idx < 0 || idx >= report.dailyTrend.length) {
            return null;
        }
        return report.dailyTrend[idx];
    });

    const totalSourceSessions = $derived.by(() => {
        if (!report || report.trafficSources.length === 0) {
            return 1;
        }
        return Math.max(
            1,
            report.trafficSources.reduce((acc, s) => acc + s.sessions, 0),
        );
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

    const totalLocationUsers = $derived.by(() => {
        if (!report || report.locations.length === 0) {
            return 1;
        }
        return Math.max(
            1,
            report.locations.reduce((acc, item) => acc + item.users, 0),
        );
    });

    const filteredTopPages = $derived.by(() => {
        if (!report) return [];
        const query = pageSearch.trim().toLowerCase();
        const items = query
            ? report.topPages.filter(
                  (p) =>
                      p.title.toLowerCase().includes(query) ||
                      p.path.toLowerCase().includes(query),
              )
            : [...report.topPages];

        items.sort((a, b) => {
            const diff = a[pageSortKey] - b[pageSortKey];
            return pageSortDir === 'asc' ? diff : -diff;
        });

        return items;
    });

    const labelStep = $derived.by(() => {
        const count = report?.dailyTrend.length ?? 0;
        if (count <= 10) return 1;
        if (count <= 16) return 2;
        return 5;
    });

    const chartWidth = 640;
    const chartHeight = 200;
    const chartPadTop = 14;
    const chartPadBottom = 10;
    const chartInnerHeight = chartHeight - chartPadTop - chartPadBottom;

    const linePoints = $derived.by(() => {
        const items = report?.dailyTrend ?? [];
        if (items.length === 0) return [];
        const max = maxTrendValue;
        const stepX = items.length > 1 ? chartWidth / (items.length - 1) : 0;

        return items.map((item, index) => {
            const value = item[chartMetric];
            const x = items.length > 1 ? index * stepX : chartWidth / 2;
            const y = chartPadTop + chartInnerHeight - (value / max) * chartInnerHeight;
            return { x, y, value, item, index };
        });
    });

    const linePath = $derived.by(() => {
        if (linePoints.length === 0) return '';
        return linePoints
            .map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
            .join(' ');
    });

    const areaPath = $derived.by(() => {
        if (linePoints.length === 0) return '';
        const baseY = chartPadTop + chartInnerHeight;
        const first = linePoints[0];
        const last = linePoints[linePoints.length - 1];
        return `${linePath} L ${last.x.toFixed(1)} ${baseY.toFixed(1)} L ${first.x.toFixed(1)} ${baseY.toFixed(1)} Z`;
    });

    function navigateRange(nextRange: RangeKey, forceRefresh = false): void {
        if (!forceRefresh && nextRange === range) return;
        isLoading = true;
        hoveredIndex = null;
        selectedIndex = null;
        selectedDevice = null;

        const query: { range: RangeKey; refresh?: number } = {
            range: nextRange,
        };
        if (forceRefresh) {
            query.refresh = 1;
        }

        router.get('/admin/analytics', query, {
            preserveScroll: true,
            onFinish: () => {
                isLoading = false;
            },
        });
    }

    function toggleSort(key: PageSortKey): void {
        if (pageSortKey === key) {
            pageSortDir = pageSortDir === 'desc' ? 'asc' : 'desc';
        } else {
            pageSortKey = key;
            pageSortDir = 'desc';
        }
    }

    function toggleDaySelection(index: number): void {
        selectedIndex = selectedIndex === index ? null : index;
    }

    function selectMetric(metric: ChartMetric): void {
        chartMetric = metric;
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
                        Google Analytics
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
                    Data disediakan oleh Google Analytics. Klik kartu metrik
                    atau titik grafik untuk melihat detail.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div
                    role="group"
                    aria-label="Rentang waktu laporan"
                    class="inline-flex rounded-md border border-white/25 bg-white/10 p-0.5"
                >
                    {#each rangeOptions as option (option.value)}
                        <button
                            type="button"
                            onclick={() => navigateRange(option.value)}
                            disabled={isLoading}
                            class="rounded px-2.5 py-1.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:opacity-60 {range ===
                            option.value
                                ? 'bg-white text-[#0B3D91] shadow-sm'
                                : 'text-white/90 hover:bg-white/15'}"
                        >
                            {option.label}
                        </button>
                    {/each}
                </div>

                {#if status.reportingConfigured}
                    <button
                        type="button"
                        onclick={() => navigateRange(range, true)}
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
            class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) px-5 py-12 text-center"
        >
            <BarChart3
                class="mx-auto size-8 text-(--bbp-muted)"
                aria-hidden="true"
            />
            <h2 class="mt-3 text-base font-semibold text-(--bbp-text)">
                Data analitik belum tersedia
            </h2>
            <p class="mt-1 text-sm text-(--bbp-muted)">
                Statistik pengunjung akan tampil di sini setelah Google Analytics
                selesai dikonfigurasi.
            </p>
        </section>
    {:else if report}
        <section
            aria-label="Ringkasan metrik pengunjung"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <button
                type="button"
                onclick={() => selectMetric('activeUsers')}
                class="rounded-xl border bg-(--bbp-surface) p-4 text-left transition-all hover:border-[#0B3D91]/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3D91] {chartMetric ===
                'activeUsers'
                    ? 'border-[#0B3D91] ring-2 ring-[#0B3D91]/20 dark:border-sky-400 dark:ring-sky-400/20'
                    : 'border-(--bbp-border)'}"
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
                    {chartMetric === 'activeUsers'
                        ? 'Sedang ditampilkan di grafik'
                        : 'Klik untuk lihat tren harian'}
                </p>
            </button>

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
                    {report.overview.activeUsers > 0
                        ? `${Math.round((report.overview.newUsers / report.overview.activeUsers) * 100)}% dari total pengunjung aktif`
                        : 'Kunjungan pertama kali ke website'}
                </p>
            </div>

            <button
                type="button"
                onclick={() => selectMetric('sessions')}
                class="rounded-xl border bg-(--bbp-surface) p-4 text-left transition-all hover:border-sky-500/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3D91] {chartMetric ===
                'sessions'
                    ? 'border-[#0B3D91] ring-2 ring-[#0B3D91]/20 dark:border-sky-400 dark:ring-sky-400/20'
                    : 'border-(--bbp-border)'}"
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
                    Bounce rate: {report.overview.bounceRate}% ·
                    {chartMetric === 'sessions'
                        ? 'Aktif di grafik'
                        : 'Klik untuk grafik'}
                </p>
            </button>

            <button
                type="button"
                onclick={() => selectMetric('pageViews')}
                class="rounded-xl border bg-(--bbp-surface) p-4 text-left transition-all hover:border-amber-500/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3D91] {chartMetric ===
                'pageViews'
                    ? 'border-[#0B3D91] ring-2 ring-[#0B3D91]/20 dark:border-sky-400 dark:ring-sky-400/20'
                    : 'border-(--bbp-border)'}"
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
                    {chartMetric === 'pageViews'
                        ? 'Sedang ditampilkan di grafik'
                        : 'Klik untuk lihat tren harian'}
                </p>
            </button>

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
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Tren Harian
                        </h2>
                        <span
                            class="rounded-full bg-(--bbp-bg) px-2 py-0.5 text-[11px] font-medium text-(--bbp-muted) tabular-nums"
                        >
                            Rata-rata {formatNumber(trendAverage)} {activeMetricMeta.unit}/hari
                        </span>
                    </div>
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
                            onclick={() => selectMetric(metric.value)}
                            class="rounded-md px-3 py-1 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3D91] {chartMetric ===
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
                <div class="py-12 text-center text-sm text-(--bbp-muted)">
                    Belum ada data trafik untuk periode ini.
                </div>
            {:else}
                <div class="mt-4 flex min-h-11 flex-wrap items-center justify-between gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-bg)/70 px-3.5 py-2 text-xs">
                    {#if activeDay}
                        <span class="font-semibold text-(--bbp-text)">
                            {formatFullDate(activeDay.date)}
                        </span>
                        <div class="flex flex-wrap items-center gap-3 tabular-nums">
                            <span
                                class={chartMetric === 'pageViews'
                                    ? 'font-bold text-[#0B3D91] dark:text-sky-300'
                                    : 'text-(--bbp-muted)'}
                            >
                                {formatNumber(activeDay.pageViews)} tayangan
                            </span>
                            <span
                                class={chartMetric === 'sessions'
                                    ? 'font-bold text-[#0B3D91] dark:text-sky-300'
                                    : 'text-(--bbp-muted)'}
                            >
                                {formatNumber(activeDay.sessions)} sesi
                            </span>
                            <span
                                class={chartMetric === 'activeUsers'
                                    ? 'font-bold text-[#0B3D91] dark:text-sky-300'
                                    : 'text-(--bbp-muted)'}
                            >
                                {formatNumber(activeDay.activeUsers)} pengunjung
                            </span>
                            {#if selectedIndex !== null && hoveredIndex === null}
                                <button
                                    type="button"
                                    onclick={() => (selectedIndex = null)}
                                    class="inline-flex items-center gap-0.5 rounded px-1.5 py-0.5 text-[11px] font-medium text-(--bbp-muted) hover:bg-(--bbp-surface) hover:text-(--bbp-text)"
                                    aria-label="Hapus pilihan tanggal"
                                >
                                    <X class="size-3" aria-hidden="true" />
                                    Reset
                                </button>
                            {/if}
                        </div>
                    {:else}
                        <span class="text-(--bbp-muted)">
                            Arahkan kursor atau klik titik pada grafik untuk
                            mengunci detail hari tersebut.
                        </span>
                        <span class="font-medium text-(--bbp-text) tabular-nums">
                            Total {formatNumber(trendTotal)} {activeMetricMeta.unit}
                        </span>
                    {/if}
                </div>

                <div class="mt-5 flex gap-2">
                    <div
                        aria-hidden="true"
                        class="flex h-52 w-10 shrink-0 flex-col justify-between py-2 text-right text-[10px] text-(--bbp-muted) tabular-nums"
                    >
                        <span>{formatNumber(maxTrendValue)}</span>
                        <span>{formatNumber(Math.round(maxTrendValue / 2))}</span>
                        <span>0</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div
                            class="relative h-52 w-full"
                            role="group"
                            aria-label="Grafik garis tren harian analitik pengunjung"
                        >
                            <svg
                                viewBox={`0 0 ${chartWidth} ${chartHeight}`}
                                preserveAspectRatio="none"
                                class="h-full w-full overflow-visible"
                                aria-hidden="true"
                            >
                                <defs>
                                    <linearGradient
                                        id="ga4TrendAreaGradient"
                                        x1="0"
                                        y1="0"
                                        x2="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#0B3D91"
                                            stop-opacity="0.22"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#0B3D91"
                                            stop-opacity="0.01"
                                        />
                                    </linearGradient>
                                </defs>

                                <line
                                    x1="0"
                                    y1={chartPadTop}
                                    x2={chartWidth}
                                    y2={chartPadTop}
                                    stroke="currentColor"
                                    class="text-(--bbp-border)/70"
                                    stroke-dasharray="4 4"
                                    stroke-width="1"
                                />
                                <line
                                    x1="0"
                                    y1={chartPadTop + chartInnerHeight / 2}
                                    x2={chartWidth}
                                    y2={chartPadTop + chartInnerHeight / 2}
                                    stroke="currentColor"
                                    class="text-(--bbp-border)/70"
                                    stroke-dasharray="4 4"
                                    stroke-width="1"
                                />
                                <line
                                    x1="0"
                                    y1={chartPadTop + chartInnerHeight}
                                    x2={chartWidth}
                                    y2={chartPadTop + chartInnerHeight}
                                    stroke="currentColor"
                                    class="text-(--bbp-border)"
                                    stroke-width="1"
                                />

                                {#if areaPath}
                                    <path
                                        d={areaPath}
                                        fill="url(#ga4TrendAreaGradient)"
                                    />
                                {/if}

                                {#if linePath}
                                    <path
                                        d={linePath}
                                        fill="none"
                                        stroke="#0B3D91"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="dark:stroke-sky-400"
                                    />
                                {/if}

                                {#if activeDay}
                                    {@const activePoint =
                                        linePoints[
                                            hoveredIndex ?? selectedIndex ?? 0
                                        ]}
                                    {#if activePoint}
                                        <line
                                            x1={activePoint.x}
                                            y1={chartPadTop}
                                            x2={activePoint.x}
                                            y2={chartPadTop + chartInnerHeight}
                                            stroke="#F59E0B"
                                            stroke-width="1"
                                            stroke-dasharray="3 3"
                                        />
                                    {/if}
                                {/if}
                            </svg>

                            {#each linePoints as point (point.item.date)}
                                {@const leftPct =
                                    (point.x / chartWidth) * 100}
                                {@const topPct =
                                    (point.y / chartHeight) * 100}
                                {@const isSelected =
                                    selectedIndex === point.index}
                                {@const isHovered =
                                    hoveredIndex === point.index}
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleDaySelection(point.index)}
                                    onmouseenter={() =>
                                        (hoveredIndex = point.index)}
                                    onmouseleave={() => (hoveredIndex = null)}
                                    onfocus={() =>
                                        (hoveredIndex = point.index)}
                                    onblur={() => (hoveredIndex = null)}
                                    aria-pressed={isSelected}
                                    aria-label={`${formatFullDate(point.item.date)}: ${formatNumber(point.value)} ${activeMetricMeta.unit}`}
                                    style={`left: ${leftPct}%; top: ${topPct}%;`}
                                    class="group absolute z-1 -translate-x-1/2 -translate-y-1/2 rounded-full p-2 focus-visible:outline-none"
                                >
                                    {#if isHovered || isSelected}
                                        <span
                                            class="pointer-events-none absolute -top-2 left-1/2 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white shadow-md tabular-nums"
                                        >
                                            {formatNumber(point.value)}
                                        </span>
                                    {/if}
                                    <span
                                        class="block rounded-full border-2 transition-all {isSelected
                                            ? 'size-3.5 border-white bg-amber-500 ring-2 ring-amber-400/60 dark:border-slate-900'
                                            : isHovered
                                              ? 'size-3 border-white bg-amber-500 dark:border-slate-900'
                                              : 'size-2 border-white bg-[#0B3D91] group-focus-visible:size-3 group-focus-visible:bg-amber-500 dark:border-slate-900 dark:bg-sky-400'}"
                                    ></span>
                                </button>
                            {/each}
                        </div>
                        <div class="relative mt-2 h-4">
                            {#each linePoints as point (point.item.date)}
                                {#if point.index % labelStep === 0 || point.index === linePoints.length - 1 || selectedIndex === point.index}
                                    <span
                                        style={`left: ${(point.x / chartWidth) * 100}%;`}
                                        class="absolute text-[10px] whitespace-nowrap tabular-nums {point.index ===
                                        0
                                            ? 'translate-x-0'
                                            : point.index ===
                                                linePoints.length - 1
                                              ? '-translate-x-full'
                                              : '-translate-x-1/2'} {selectedIndex ===
                                        point.index
                                            ? 'font-bold text-[#0B3D91] dark:text-sky-300'
                                            : 'text-(--bbp-muted)'}"
                                    >
                                        {point.item.label}
                                    </span>
                                {/if}
                            {/each}
                        </div>
                    </div>
                </div>
            {/if}
        </section>

        <div class="grid gap-5 lg:grid-cols-12">
            <section
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) lg:col-span-7"
            >
                <div
                    class="flex flex-col gap-3 border-b border-(--bbp-border) px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div>
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Halaman Terpopuler
                        </h2>
                        <p class="text-xs text-(--bbp-muted)">
                            Menampilkan {filteredTopPages.length} dari
                            {report.topPages.length} halaman
                        </p>
                    </div>

                    <div class="relative w-full sm:w-56">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-(--bbp-muted)"
                            aria-hidden="true"
                        />
                        <input
                            type="search"
                            bind:value={pageSearch}
                            placeholder="Cari judul atau path..."
                            aria-label="Cari halaman terpopuler"
                            class="h-8 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) pr-2.5 pl-8 text-xs text-(--bbp-text) placeholder:text-(--bbp-muted) focus:border-[#0B3D91] focus:outline-none focus:ring-2 focus:ring-[#0B3D91]/20"
                        />
                    </div>
                </div>

                {#if filteredTopPages.length === 0}
                    <div
                        class="px-5 py-10 text-center text-sm text-(--bbp-muted)"
                    >
                        {pageSearch.trim()
                            ? 'Tidak ada halaman yang cocok dengan pencarian.'
                            : 'Belum ada data halaman.'}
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
                                        <button
                                            type="button"
                                            onclick={() => toggleSort('views')}
                                            class="inline-flex items-center gap-1 hover:text-(--bbp-text)"
                                        >
                                            Tayangan
                                            {#if pageSortKey === 'views'}
                                                {#if pageSortDir === 'desc'}
                                                    <ArrowDown
                                                        class="size-3"
                                                        aria-hidden="true"
                                                    />
                                                {:else}
                                                    <ArrowUp
                                                        class="size-3"
                                                        aria-hidden="true"
                                                    />
                                                {/if}
                                            {/if}
                                        </button>
                                    </th>
                                    <th class="px-4 py-2.5 text-right sm:px-5">
                                        <button
                                            type="button"
                                            onclick={() => toggleSort('users')}
                                            class="inline-flex items-center gap-1 hover:text-(--bbp-text)"
                                        >
                                            Pengunjung
                                            {#if pageSortKey === 'users'}
                                                {#if pageSortDir === 'desc'}
                                                    <ArrowDown
                                                        class="size-3"
                                                        aria-hidden="true"
                                                    />
                                                {:else}
                                                    <ArrowUp
                                                        class="size-3"
                                                        aria-hidden="true"
                                                    />
                                                {/if}
                                            {/if}
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-(--bbp-border)/70">
                                {#each filteredTopPages as pageItem (pageItem.path + pageItem.title)}
                                    <tr
                                        class="transition-colors hover:bg-(--bbp-bg)/60"
                                    >
                                        <td class="px-4 py-3 sm:px-5">
                                            <p
                                                class="line-clamp-1 font-medium text-(--bbp-text)"
                                            >
                                                {pageItem.title}
                                            </p>
                                            {#if pageItem.path.startsWith('/')}
                                                <a
                                                    href={pageItem.path}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex max-w-full items-center gap-1 truncate font-mono text-xs text-(--bbp-muted) hover:text-[#0B3D91] hover:underline dark:hover:text-sky-300"
                                                >
                                                    <span class="truncate">
                                                        {pageItem.path}
                                                    </span>
                                                    <ExternalLink
                                                        class="size-3 shrink-0"
                                                        aria-hidden="true"
                                                    />
                                                </a>
                                            {:else}
                                                <p
                                                    class="truncate font-mono text-xs text-(--bbp-muted)"
                                                >
                                                    {pageItem.path}
                                                </p>
                                            {/if}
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
                                {@const sharePercent = Math.round(
                                    (source.sessions / totalSourceSessions) *
                                        100,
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
                                            ({sharePercent}%)
                                        </span>
                                    </div>
                                    <div
                                        class="h-2 overflow-hidden rounded-full bg-(--bbp-bg)"
                                    >
                                        <div
                                            class="h-full rounded-full bg-[#0B3D91] transition-all dark:bg-sky-400"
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
                        <div class="px-4 pt-4 sm:px-5">
                            <div
                                class="flex h-2.5 w-full overflow-hidden rounded-full bg-(--bbp-bg)"
                                role="img"
                                aria-label="Proporsi pengguna berdasarkan perangkat"
                            >
                                {#each report.devices as item (item.device)}
                                    {@const pct = Math.max(
                                        2,
                                        Math.round(
                                            (item.users / totalDeviceUsers) *
                                                100,
                                        ),
                                    )}
                                    <div
                                        class="h-full transition-opacity {deviceColorClass(
                                            item.device,
                                        )} {selectedDevice &&
                                        selectedDevice !== item.device
                                            ? 'opacity-35'
                                            : 'opacity-100'}"
                                        style="width: {pct}%"
                                    ></div>
                                {/each}
                            </div>
                        </div>
                        <div class="mt-2 divide-y divide-(--bbp-border)/70">
                            {#each report.devices as item (item.device)}
                                {@const pct = Math.round(
                                    (item.users / totalDeviceUsers) * 100,
                                )}
                                {@const isActive =
                                    selectedDevice === item.device}
                                <button
                                    type="button"
                                    onclick={() =>
                                        (selectedDevice = isActive
                                            ? null
                                            : item.device)}
                                    class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition-colors hover:bg-(--bbp-bg)/60 sm:px-5 {isActive
                                        ? 'bg-(--bbp-bg)/80'
                                        : ''}"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="size-2.5 shrink-0 rounded-full {deviceColorClass(
                                                item.device,
                                            )}"
                                            aria-hidden="true"
                                        ></span>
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
                                        <div>
                                            <span
                                                class="text-sm font-medium text-(--bbp-text)"
                                            >
                                                {deviceLabel(item.device)}
                                            </span>
                                            {#if isActive}
                                                <p
                                                    class="text-[11px] text-(--bbp-muted) tabular-nums"
                                                >
                                                    {formatNumber(item.sessions)}
                                                    sesi tercatat
                                                </p>
                                            {/if}
                                        </div>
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
                                </button>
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
                                {@const pct = Math.round(
                                    (loc.users / totalLocationUsers) * 100,
                                )}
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
                                    <div class="shrink-0 text-right tabular-nums">
                                        <span
                                            class="text-sm font-semibold text-(--bbp-text)"
                                        >
                                            {formatNumber(loc.users)}
                                        </span>
                                        <span
                                            class="ml-1 text-xs text-(--bbp-muted)"
                                        >
                                            ({pct}%)
                                        </span>
                                    </div>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </section>
            </div>
        </div>
    {/if}
</div>
