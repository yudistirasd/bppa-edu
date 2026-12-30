<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import BookOpenCheck from '@lucide/svelte/icons/book-open-check';
    import CalendarClock from '@lucide/svelte/icons/calendar-clock';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import FileText from '@lucide/svelte/icons/file-text';
    import LayoutTemplate from '@lucide/svelte/icons/layout-template';
    import Newspaper from '@lucide/svelte/icons/newspaper';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Star from '@lucide/svelte/icons/star';
    import Tag from '@lucide/svelte/icons/tag';
    import TrendingUp from '@lucide/svelte/icons/trending-up';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import Wallet from '@lucide/svelte/icons/wallet';
    import AppHead from '@/components/AppHead.svelte';
    import {
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface DashboardStats {
        classesTotal: number;
        classesActive: number;
        classesRecommended: number;
        materialsTotal: number;
        materialsWithFile: number;
        materialsWithAssignment: number;
        materialsFinalProject: number;
        schedulesActive: number;
        postsTotal: number;
        postsPublished: number;
        postsDraft: number;
        landingSectionsTotal: number;
        landingSectionsVisible: number;
        usersTotal: number;
        usersAdmin: number;
        participantsTotal: number;
        participantsAccountOnly: number;
        participantsRegistered: number;
        registrationsTotal: number;
        registrationsPaid: number;
        registrationsPendingReview: number;
        registrationsPaymentVerification: number;
        registrationsNeedsReview: number;
        finalProjectsSubmitted: number;
        revenue: number;
        grossRevenue: number;
        totalDiscount: number;
    }

    interface PesertaSummary {
        participantCode: string | null;
        profileComplete: boolean;
        registrationsCount: number;
        paidClassesCount: number;
        certificatesCount: number;
        recentRegistrations: Array<{
            id: string;
            registration_number: string;
            class_name: string;
            wave_name: string;
            status: string;
            total_amount: number;
        }>;
    }

    interface ClassSummary {
        id: string;
        slug: string;
        name: string;
        category: string;
        total_meetings: number;
        quota: number;
        is_active: boolean;
        is_recommended_package: boolean;
        materials_count: number;
        schedules_count: number;
    }

    interface ScheduleSummary {
        id: string;
        className: string;
        classSlug: string | null;
        session1Day: string;
        session1Slots: string[];
        session2Day: string;
        session2Time: string;
    }

    interface PostSummary {
        id: string;
        slug: string;
        title: string;
        category: string;
        published_label: string;
        is_published: boolean;
    }

    let {
        isAdmin = false,
        stats = null,
        recentClasses = [],
        activeSchedules = [],
        recentPosts = [],
        pesertaSummary = null,
    }: {
        isAdmin?: boolean;
        stats?: DashboardStats | null;
        recentClasses?: ClassSummary[];
        activeSchedules?: ScheduleSummary[];
        recentPosts?: PostSummary[];
        pesertaSummary?: PesertaSummary | null;
    } = $props();

    const user = $derived(page.props.auth?.user);
    const firstName = $derived(user?.name?.split(' ')[0] ?? 'Admin');

    const kpiCards = $derived(
        stats
            ? [
                  {
                      label: 'Kelas Aktif',
                      value: stats.classesActive,
                      detail: `${stats.classesTotal} total kelas · ${stats.classesRecommended} rekomendasi`,
                      href: '/admin/classes',
                      icon: BookOpenCheck,
                  },
                  {
                      label: 'Materi & Tugas',
                      value: stats.materialsTotal,
                      detail: `${stats.materialsWithFile} berfile · ${stats.materialsWithAssignment} tugas · ${stats.materialsFinalProject} proyek akhir`,
                      href: '/admin/classes',
                      icon: FileText,
                  },
                  {
                      label: 'Jadwal Aktif',
                      value: stats.schedulesActive,
                      detail: 'Slot sesi berjalan saat ini',
                      href: '/admin/classes',
                      icon: CalendarClock,
                  },
                  {
                      label: 'Berita Publik',
                      value: stats.postsPublished,
                      detail: `${stats.postsTotal} total · ${stats.postsDraft} draft`,
                      href: '/admin/berita',
                      icon: Newspaper,
                  },
              ]
            : [],
    );
</script>

<AppHead title="Dashboard" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    {#if isAdmin && stats}
        <section
            class="rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm sm:p-6"
        >
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300"
                        >
                            Portal Admin
                        </span>
                        <span class="text-xs text-slate-200">
                            Berkah Bina Prestasi Academy
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        Selamat datang, {firstName}
                    </h1>
                    <p class="max-w-2xl text-sm text-slate-200">
                        Ringkasan kelas, materi, jadwal aktif, berita, dan
                        konten landing page dari data saat ini.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/admin/classes"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md bg-white px-3.5 text-sm font-semibold text-[#0B3D91] transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <BookOpenCheck class="size-4" aria-hidden="true" />
                        Kelola Kelas
                    </Link>
                    <Link
                        href="/admin/berita"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-white/35 bg-white/10 px-3.5 text-sm font-medium text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <Newspaper class="size-4" aria-hidden="true" />
                        Kelola Berita
                    </Link>
                    <Link
                        href="/admin/landing"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-white/35 bg-white/10 px-3.5 text-sm font-medium text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <SlidersHorizontal class="size-4" aria-hidden="true" />
                        Konten Landing
                    </Link>
                </div>
            </div>
        </section>

        <section
            aria-label="Peserta dan pendaftaran"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
        >
            <Link
                href="/admin/users"
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 transition-colors hover:border-(--bbp-blue)"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Baru Buat Akun
                    </p>
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-500/10 text-slate-700 dark:bg-slate-400/15 dark:text-slate-300">
                        <UserPlus class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums">
                    {stats.participantsAccountOnly}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Belum daftar kelas (dari {stats.participantsTotal} akun peserta)
                </p>
            </Link>

            <Link
                href="/admin/registrations"
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 transition-colors hover:border-(--bbp-blue)"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Sudah Daftar Kelas
                    </p>
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#0B3D91]/10 text-[#0B3D91] dark:bg-sky-400/15 dark:text-sky-300">
                        <UserCheck class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums">
                    {stats.participantsRegistered}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    {stats.registrationsTotal} total pendaftaran · {stats.registrationsPaid} lunas
                </p>
            </Link>

            <Link
                href="/admin/registrations?status=pending_review"
                class="rounded-xl border p-4 transition-colors {stats.registrationsPendingReview > 0
                    ? 'border-amber-300 bg-amber-50/60 hover:border-amber-500 dark:border-amber-800 dark:bg-amber-950/25'
                    : 'border-(--bbp-border) bg-(--bbp-surface) hover:border-(--bbp-blue)'}"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Perlu Review Berkas
                    </p>
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300">
                        <ClipboardCheck class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums">
                    {stats.registrationsPendingReview}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Menunggu persetujuan tata tertib &amp; surat
                </p>
            </Link>

            <Link
                href="/admin/registrations?status=payment_verification"
                class="rounded-xl border p-4 transition-colors {stats.registrationsPaymentVerification > 0
                    ? 'border-sky-300 bg-sky-50/60 hover:border-sky-500 dark:border-sky-800 dark:bg-sky-950/25'
                    : 'border-(--bbp-border) bg-(--bbp-surface) hover:border-(--bbp-blue)'}"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-(--bbp-muted)">
                        Verifikasi Pembayaran
                    </p>
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-500/15 text-sky-700 dark:text-sky-300">
                        <Wallet class="size-4" aria-hidden="true" />
                    </div>
                </div>
                <p class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text) tabular-nums">
                    {stats.registrationsPaymentVerification}
                </p>
                <p class="mt-1 text-xs text-(--bbp-muted)">
                    Total perlu ditinjau: {stats.registrationsNeedsReview} pendaftaran
                </p>
            </Link>
        </section>

        <section
            aria-label="Ringkasan keuangan"
            class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-(--bbp-navy)">
                        Keuangan (Pendaftaran Lunas)
                    </h2>
                    <p class="text-xs text-(--bbp-muted)">
                        Dihitung dari {stats.registrationsPaid} transaksi berstatus lunas.
                    </p>
                </div>
                <Link
                    href="/admin/registrations?status=paid"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-(--bbp-blue) hover:underline"
                >
                    Lihat transaksi lunas
                    <ArrowRight class="size-3.5" aria-hidden="true" />
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-emerald-300 bg-emerald-50/60 p-4 dark:border-emerald-800 dark:bg-emerald-950/25">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">
                            Revenue (Bersih)
                        </p>
                        <Wallet class="size-4 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-emerald-900 tabular-nums dark:text-emerald-200">
                        {formatRupiah(stats.revenue)}
                    </p>
                    <p class="mt-1 text-xs text-emerald-800/80 dark:text-emerald-300/80">
                        Total uang masuk terverifikasi
                    </p>
                </div>

                <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-bg) p-4">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-(--bbp-muted)">
                            Omset Kotor
                        </p>
                        <TrendingUp class="size-4 text-(--bbp-navy)" aria-hidden="true" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-(--bbp-text) tabular-nums">
                        {formatRupiah(stats.grossRevenue)}
                    </p>
                    <p class="mt-1 text-xs text-(--bbp-muted)">
                        Total nilai sebelum potongan diskon
                    </p>
                </div>

                <div class="rounded-xl border border-amber-300 bg-amber-50/60 p-4 dark:border-amber-800 dark:bg-amber-950/25">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-300">
                            Total Diskon Dikeluarkan
                        </p>
                        <Tag class="size-4 text-amber-700 dark:text-amber-400" aria-hidden="true" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-amber-900 tabular-nums dark:text-amber-200">
                        {formatRupiah(stats.totalDiscount)}
                    </p>
                    <p class="mt-1 text-xs text-amber-800/80 dark:text-amber-300/80">
                        Selisih omset kotor dan revenue
                    </p>
                </div>
            </div>
        </section>

        <section
            aria-label="Ringkasan statistik"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            {#each kpiCards as card (card.label)}
                <Link
                    href={card.href}
                    class="group rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 transition-colors hover:border-(--bbp-blue) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
                >
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-(--bbp-muted)">
                            {card.label}
                        </p>
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-(--bbp-navy)/10 text-(--bbp-navy)"
                        >
                            <card.icon class="size-4" aria-hidden="true" />
                        </div>
                    </div>
                    <p
                        class="mt-2 text-3xl font-bold tracking-tight text-(--bbp-text)"
                    >
                        {card.value}
                    </p>
                    <p class="mt-1 text-xs text-(--bbp-muted)">
                        {card.detail}
                    </p>
                </Link>
            {/each}
        </section>

        <section class="grid gap-4 sm:grid-cols-2">
            <Link
                href="/admin/landing"
                class="flex items-center justify-between gap-4 rounded-xl border border-(--bbp-border) bg-(--bbp-bg) px-4 py-3.5 transition-colors hover:border-(--bbp-blue) hover:bg-(--bbp-surface)/60"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-(--bbp-navy)/10 text-(--bbp-navy)"
                    >
                        <LayoutTemplate class="size-4" aria-hidden="true" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-(--bbp-text)">
                            Section Landing Page
                        </p>
                        <p class="text-xs text-(--bbp-muted)">
                            {stats.landingSectionsVisible} tampil dari {stats.landingSectionsTotal}
                            section
                        </p>
                    </div>
                </div>
                <ArrowRight
                    class="size-4 shrink-0 text-(--bbp-muted)"
                    aria-hidden="true"
                />
            </Link>

            <div
                class="flex items-center justify-between gap-4 rounded-xl border border-(--bbp-border) bg-(--bbp-bg) px-4 py-3.5"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-(--bbp-gold-soft) text-(--bbp-gold)"
                    >
                        <Users class="size-4" aria-hidden="true" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-(--bbp-text)">
                            Pengguna Terdaftar
                        </p>
                        <p class="text-xs text-(--bbp-muted)">
                            {stats.usersTotal} total · {stats.usersAdmin} admin
                        </p>
                    </div>
                </div>
                <span
                    class="rounded-full bg-(--bbp-surface) px-2.5 py-1 text-xs font-semibold text-(--bbp-navy)"
                >
                    {stats.usersTotal}
                </span>
            </div>
        </section>

        <div class="grid gap-5 lg:grid-cols-12">
            <section
                class="rounded-xl border border-(--bbp-border) bg-(--bbp-bg) lg:col-span-7"
            >
                <div
                    class="flex items-center justify-between border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                >
                    <div>
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Program &amp; Kelas
                        </h2>
                        <p class="text-xs text-(--bbp-muted)">
                            Daftar kelas terbaru beserta jumlah materi dan jadwal
                        </p>
                    </div>
                    <Link
                        href="/admin/classes"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-(--bbp-blue) hover:underline"
                    >
                        Kelola
                        <ArrowRight class="size-3.5" aria-hidden="true" />
                    </Link>
                </div>

                {#if recentClasses.length === 0}
                    <div
                        class="px-5 py-10 text-center text-sm text-(--bbp-muted)"
                    >
                        Belum ada data kelas. Tambahkan kelas pertama di menu
                        Kelas &amp; Jadwal.
                    </div>
                {:else}
                    <div class="divide-y divide-(--bbp-border)/70">
                        {#each recentClasses as item (item.id)}
                            <Link
                                href="/admin/classes"
                                class="flex flex-col gap-2 px-4 py-3.5 transition-colors hover:bg-(--bbp-surface) sm:flex-row sm:items-center sm:justify-between sm:px-5"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="truncate text-sm font-semibold text-(--bbp-text)"
                                        >
                                            {item.name}
                                        </span>
                                        {#if item.is_recommended_package}
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-(--bbp-gold-soft) px-2 py-0.5 text-[11px] font-semibold text-(--bbp-gold)"
                                            >
                                                <Star
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                Rekomendasi
                                            </span>
                                        {/if}
                                    </div>
                                    <p class="text-xs text-(--bbp-muted)">
                                        {item.category} · {item.total_meetings}
                                        pertemuan · kuota {item.quota}
                                    </p>
                                </div>

                                <div
                                    class="flex shrink-0 flex-wrap items-center gap-2 text-xs"
                                >
                                    <span
                                        class="rounded-md bg-(--bbp-surface) px-2 py-1 font-medium text-(--bbp-text)"
                                    >
                                        {item.materials_count} materi
                                    </span>
                                    <span
                                        class="rounded-md bg-(--bbp-surface) px-2 py-1 font-medium text-(--bbp-text)"
                                    >
                                        {item.schedules_count} jadwal
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[11px] font-semibold {item.is_active
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'}"
                                    >
                                        {item.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>
                            </Link>
                        {/each}
                    </div>
                {/if}
            </section>

            <div class="flex flex-col gap-5 lg:col-span-5">
                <section
                    class="rounded-xl border border-(--bbp-border) bg-(--bbp-bg)"
                >
                    <div
                        class="flex items-center justify-between border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                    >
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Jadwal Aktif
                        </h2>
                        <Link
                            href="/admin/classes"
                            class="text-xs font-semibold text-(--bbp-blue) hover:underline"
                        >
                            Lihat
                        </Link>
                    </div>

                    {#if activeSchedules.length === 0}
                        <div
                            class="px-5 py-8 text-center text-sm text-(--bbp-muted)"
                        >
                            Belum ada jadwal aktif.
                        </div>
                    {:else}
                        <ul class="divide-y divide-(--bbp-border)/70">
                            {#each activeSchedules as schedule (schedule.id)}
                                <li class="px-4 py-3 sm:px-5">
                                    <p
                                        class="truncate text-sm font-semibold text-(--bbp-text)"
                                    >
                                        {schedule.className}
                                    </p>
                                    <p class="mt-0.5 text-xs text-(--bbp-muted)">
                                        {schedule.session1Day}
                                        {#if schedule.session1Slots.length > 0}
                                            ({schedule.session1Slots.join(', ')})
                                        {/if}
                                    </p>
                                    <p class="text-xs text-(--bbp-muted)">
                                        {schedule.session2Day}: {schedule.session2Time}
                                    </p>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </section>

                <section
                    class="rounded-xl border border-(--bbp-border) bg-(--bbp-bg)"
                >
                    <div
                        class="flex items-center justify-between border-b border-(--bbp-border) px-4 py-3.5 sm:px-5"
                    >
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Berita Terbaru
                        </h2>
                        <Link
                            href="/admin/berita"
                            class="text-xs font-semibold text-(--bbp-blue) hover:underline"
                        >
                            Kelola
                        </Link>
                    </div>

                    {#if recentPosts.length === 0}
                        <div
                            class="px-5 py-8 text-center text-sm text-(--bbp-muted)"
                        >
                            Belum ada artikel berita.
                        </div>
                    {:else}
                        <ul class="divide-y divide-(--bbp-border)/70">
                            {#each recentPosts as post (post.id)}
                                <li class="px-4 py-3 sm:px-5">
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <p
                                            class="line-clamp-2 text-sm font-semibold text-(--bbp-text)"
                                        >
                                            {post.title}
                                        </p>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {post.is_published
                                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-(--bbp-gold-soft) text-(--bbp-gold)'}"
                                        >
                                            {post.is_published
                                                ? 'Publik'
                                                : 'Draft'}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-(--bbp-muted)">
                                        {post.category} · {post.published_label}
                                    </p>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </section>
            </div>
        </div>
    {:else}
        <section
            class="rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm sm:p-6"
        >
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300"
                        >
                            Portal Peserta
                        </span>
                        {#if pesertaSummary?.participantCode}
                            <span class="rounded bg-white/15 px-2 py-0.5 font-mono text-xs text-white">
                                ID: {pesertaSummary.participantCode}
                            </span>
                        {/if}
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Halo, {firstName}
                    </h1>
                    <p class="max-w-xl text-sm text-slate-200">
                        {#if pesertaSummary && !pesertaSummary.profileComplete}
                            Lengkapi biodata peserta terlebih dahulu sebelum mendaftar kelas.
                        {:else}
                            Kelola pendaftaran, pembayaran, akses kelas, tugas akhir, serta sertifikat Anda.
                        {/if}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    {#if pesertaSummary && !pesertaSummary.profileComplete}
                        <Link
                            href="/peserta/profil"
                            class="inline-flex h-9 items-center rounded-md bg-white px-3.5 text-sm font-semibold text-[#0B3D91] hover:bg-slate-100"
                        >
                            Lengkapi Biodata
                        </Link>
                    {:else}
                        <Link
                            href="/peserta/pendaftaran/baru"
                            class="inline-flex h-9 items-center rounded-md bg-white px-3.5 text-sm font-semibold text-[#0B3D91] hover:bg-slate-100"
                        >
                            Daftar Kelas
                        </Link>
                        <Link
                            href="/peserta/kelas"
                            class="inline-flex h-9 items-center rounded-md border border-white/35 bg-white/10 px-3.5 text-sm font-medium text-white hover:bg-white/20"
                        >
                            Kelas Saya
                        </Link>
                    {/if}
                </div>
            </div>
        </section>

        {#if pesertaSummary}
            <section class="grid gap-4 sm:grid-cols-3">
                <Link
                    href="/peserta/pendaftaran"
                    class="rounded-xl border border-sky-200 border-t-4 border-t-[#0B3D91] bg-sky-50/70 p-4 transition-colors hover:border-sky-400 dark:border-sky-800 dark:bg-sky-950/35"
                >
                    <p class="text-sm font-semibold text-[#0B3D91] dark:text-sky-300">Total Pendaftaran</p>
                    <p class="mt-2 text-3xl font-extrabold text-(--bbp-text)">
                        {pesertaSummary.registrationsCount}
                    </p>
                    <p class="mt-1 text-xs text-(--bbp-muted)">Pantau status berkas &amp; pembayaran</p>
                </Link>
                <Link
                    href="/peserta/kelas"
                    class="rounded-xl border border-emerald-200 border-t-4 border-t-emerald-600 bg-emerald-50/70 p-4 transition-colors hover:border-emerald-400 dark:border-emerald-800 dark:bg-emerald-950/35"
                >
                    <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Kelas Terbuka</p>
                    <p class="mt-2 text-3xl font-extrabold text-(--bbp-text)">
                        {pesertaSummary.paidClassesCount}
                    </p>
                    <p class="mt-1 text-xs text-(--bbp-muted)">Lanjutkan materi &amp; tugas Anda</p>
                </Link>
                <Link
                    href="/peserta/sertifikat"
                    class="rounded-xl border border-amber-200 border-t-4 border-t-amber-500 bg-amber-50/70 p-4 transition-colors hover:border-amber-400 dark:border-amber-800 dark:bg-amber-950/35"
                >
                    <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Sertifikat &amp; Transkrip</p>
                    <p class="mt-2 text-3xl font-extrabold text-(--bbp-text)">
                        {pesertaSummary.certificatesCount}
                    </p>
                    <p class="mt-1 text-xs text-(--bbp-muted)">Dokumen kelulusan siap diunduh</p>
                </Link>
            </section>

            {#if pesertaSummary.recentRegistrations.length > 0}
                <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-bg)">
                    <div class="flex items-center justify-between border-b border-(--bbp-border) px-4 py-3.5 sm:px-5">
                        <h2 class="text-base font-bold text-(--bbp-navy)">Pendaftaran Terbaru</h2>
                        <Link href="/peserta/pendaftaran" class="text-xs font-semibold text-(--bbp-blue) hover:underline">
                            Lihat semua
                        </Link>
                    </div>
                    <div class="divide-y divide-(--bbp-border)/70">
                        {#each pesertaSummary.recentRegistrations as reg (reg.id)}
                            {@const meta = getStatusMeta(registrationStatusMeta, reg.status)}
                            <Link
                                href={`/peserta/pendaftaran/${reg.id}`}
                                class="flex flex-col gap-2 px-4 py-3.5 transition-colors hover:bg-(--bbp-surface) sm:flex-row sm:items-center sm:justify-between sm:px-5"
                            >
                                <div>
                                    <p class="text-sm font-semibold text-(--bbp-text)">{reg.class_name}</p>
                                    <p class="text-xs text-(--bbp-muted)">
                                        {reg.registration_number} · {reg.wave_name} · {formatRupiah(reg.total_amount)}
                                    </p>
                                </div>
                                <span class="w-fit rounded-full px-2.5 py-0.5 text-[11px] font-semibold {meta.className}">
                                    {meta.label}
                                </span>
                            </Link>
                        {/each}
                    </div>
                </section>
            {/if}
        {/if}
    {/if}
</div>
