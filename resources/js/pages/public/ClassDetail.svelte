<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Check from '@lucide/svelte/icons/check';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type {
        ClassSchedule,
        CoursePackage,
        CurriculumTrack,
        LandingContent,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { login } from '@/routes';

    let {
        landingContent,
        coursePackage,
        curriculum,
        courseSchedules = [],
    }: {
        landingContent?: LandingContent;
        coursePackage: CoursePackage | null;
        curriculum: CurriculumTrack | null;
        courseSchedules?: ClassSchedule[];
    } = $props();

    const title = $derived(coursePackage?.name ?? curriculum?.label ?? 'Detail Kelas');
    const coverUrl = $derived(coursePackage?.coverUrl ?? curriculum?.coverUrl ?? null);
</script>

<AppHead title={`${title} - BBP Academy`}>
    <meta
        name="description"
        content={coursePackage?.summary ?? `Rincian materi, jadwal, dan biaya ${title} di BBP Academy.`}
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <Link
                href="/kelas"
                class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--bbp-navy)] hover:underline"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                Kembali ke Semua Kelas
            </Link>

            <div class="mt-4 grid gap-8 lg:grid-cols-12 lg:items-start">
                <div class="lg:col-span-7">
                    <div class="mx-auto max-w-md overflow-hidden rounded-2xl border border-[var(--bbp-border)] bg-[#072963] shadow-sm lg:mx-0">
                        {#if coverUrl}
                            <img
                                src={coverUrl}
                                alt={`Cover ${title}`}
                                class="aspect-[1055/1491] w-full object-contain object-center"
                            />
                        {:else}
                            <div class="flex aspect-[1055/1491] w-full flex-col items-center justify-center bg-[#0B3D91] p-8 text-center text-white">
                                <BookOpen class="size-12 text-amber-300" aria-hidden="true" />
                                <p class="mt-3 text-2xl font-bold">{title}</p>
                                {#if coursePackage?.category}
                                    <p class="mt-1 text-sm text-slate-200">{coursePackage.category}</p>
                                {/if}
                            </div>
                        {/if}
                    </div>

                    <div class="mt-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            {#if coursePackage?.category}
                                <span class="rounded-md bg-[var(--bbp-bg)] px-2.5 py-1 text-[var(--bbp-navy)]">
                                    {coursePackage.category}
                                </span>
                            {/if}
                            {#if coursePackage?.sessions}
                                <span class="inline-flex items-center gap-1 rounded-md bg-[var(--bbp-bg)] px-2.5 py-1 text-[var(--bbp-text)]">
                                    <BookOpen class="size-3.5 text-[var(--bbp-navy)]" aria-hidden="true" />
                                    {coursePackage.sessions} Pertemuan
                                </span>
                            {/if}
                            {#if coursePackage?.quota}
                                <span class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2.5 py-1 text-amber-900 dark:bg-amber-950 dark:text-amber-300">
                                    <Users class="size-3.5" aria-hidden="true" />
                                    Kuota {coursePackage.quota} peserta
                                </span>
                            {/if}
                        </div>

                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-4xl">
                            {title}
                        </h1>
                        {#if coursePackage?.summary}
                            <p class="mt-3 text-base leading-relaxed text-[var(--bbp-muted)]">
                                {coursePackage.summary}
                            </p>
                        {/if}
                    </div>
                </div>

                {#if coursePackage}
                    <aside class="rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-6 shadow-xs lg:col-span-5 lg:sticky lg:top-32">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--bbp-muted)]">
                            Rincian Biaya Paket
                        </p>
                        <p class="mt-1 text-3xl font-extrabold text-[var(--bbp-navy)] tabular-nums">
                            {coursePackage.totalFee}
                        </p>

                        <dl class="mt-4 space-y-2 border-t border-[var(--bbp-border)] pt-4 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--bbp-muted)]">
                                    {coursePackage.sessions}x Pertemuan @ {coursePackage.perSessionFee}
                                </dt>
                                <dd class="font-semibold text-[var(--bbp-text)] tabular-nums">
                                    {coursePackage.tuitionTotal}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--bbp-muted)]">Biaya Pendaftaran</dt>
                                <dd class="font-semibold text-[var(--bbp-text)] tabular-nums">
                                    {coursePackage.registrationFee}
                                </dd>
                            </div>
                            {#if curriculum?.passingScore}
                                <div class="flex justify-between gap-2">
                                    <dt class="text-[var(--bbp-muted)]">Standar Lulus</dt>
                                    <dd class="font-semibold text-[var(--bbp-navy)]">
                                        {curriculum.passingScore}
                                    </dd>
                                </div>
                            {/if}
                        </dl>

                        {#if coursePackage.outputs?.length}
                            <div class="mt-5 border-t border-[var(--bbp-border)] pt-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-[var(--bbp-muted)]">
                                    Output Belajar
                                </p>
                                <ul class="mt-2.5 space-y-2 text-sm text-[var(--bbp-text)]">
                                    {#each coursePackage.outputs as output (output)}
                                        <li class="flex items-start gap-2">
                                            <Check class="mt-0.5 size-4 shrink-0 text-[var(--bbp-navy)]" aria-hidden="true" />
                                            <span>{output}</span>
                                        </li>
                                    {/each}
                                </ul>
                            </div>
                        {/if}

                        <div class="mt-6 flex flex-col gap-2.5">
                            <Link
                                href={toUrl(login())}
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#0B3D91] px-5 text-sm font-bold text-white transition-colors hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                            >
                                Daftar {coursePackage.name}
                            </Link>
                            <Link
                                href="/jadwal"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-5 text-sm font-semibold text-[var(--bbp-text)] transition-colors hover:border-[var(--bbp-blue)]"
                            >
                                Cek Jadwal Gelombang
                            </Link>
                        </div>
                    </aside>
                {/if}
            </div>
        </div>
    </section>

    {#if curriculum}
        <section class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl">
                            Materi &amp; Kurikulum per Pertemuan
                        </h2>
                        <p class="mt-1 text-sm text-[var(--bbp-muted)]">
                            {curriculum.subtitle}
                        </p>
                    </div>
                    <div class="inline-flex w-fit items-center gap-2 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-3.5 py-2 text-xs font-semibold text-[var(--bbp-text)]">
                        <Award class="size-4 text-[var(--bbp-gold)]" aria-hidden="true" />
                        <span>Dokumen: {curriculum.documents.join(', ')}</span>
                    </div>
                </div>

                {#if curriculum.topics.length === 0}
                    <div class="mt-6 rounded-xl border border-dashed border-[var(--bbp-border)] p-8 text-center text-sm text-[var(--bbp-muted)]">
                        Rincian materi pertemuan akan segera diperbarui.
                    </div>
                {:else}
                    <div class="mt-8 grid gap-6 md:grid-cols-2">
                        {#each curriculum.topics as topic (topic.title)}
                            <article class="flex flex-col overflow-hidden rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] shadow-xs sm:flex-row">
                                {#if topic.coverUrl}
                                    <div class="relative aspect-[1055/1491] w-full shrink-0 overflow-hidden bg-slate-900 sm:w-44">
                                        <img
                                            src={topic.coverUrl}
                                            alt={`Cover ${topic.title}`}
                                            class="h-full w-full object-contain object-center"
                                            loading="lazy"
                                        />
                                        <span class="absolute top-2.5 left-2.5 rounded-md bg-[#0B3D91]/90 px-2 py-0.5 text-[11px] font-bold text-white">
                                            {topic.meeting}
                                        </span>
                                    </div>
                                {/if}

                                <div class="flex flex-1 flex-col justify-between p-5">
                                    <div>
                                        {#if !topic.coverUrl}
                                            <div class="mb-2 flex items-center justify-between gap-2">
                                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[var(--bbp-navy)]">
                                                    <BookOpen class="size-3.5" aria-hidden="true" />
                                                    {topic.meeting}
                                                </span>
                                                {#if topic.isFinalProject}
                                                    <span class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-300">
                                                        Proyek Akhir
                                                    </span>
                                                {/if}
                                            </div>
                                        {/if}
                                        <h3 class="text-lg font-bold text-[var(--bbp-text)]">
                                            {topic.title}
                                        </h3>
                                        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--bbp-muted)]">
                                            {#each topic.targets as target (target)}
                                                <li>{target}</li>
                                            {/each}
                                        </ul>
                                    </div>

                                    <div class="mt-4 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] px-3.5 py-2.5 text-xs">
                                        <span class="font-semibold text-[var(--bbp-text)]">Hasil Karya: </span>
                                        <span class="text-[var(--bbp-muted)]">{topic.deliverable}</span>
                                    </div>
                                </div>
                            </article>
                        {/each}
                    </div>
                {/if}
            </div>
        </section>
    {/if}

    {#if courseSchedules.length > 0}
        <section class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[var(--bbp-text)]">
                    <CalendarDays class="size-6 text-[var(--bbp-navy)]" aria-hidden="true" />
                    Jadwal Kelas Offline {title}
                </h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    {#each courseSchedules as sch (`${sch.id}-${sch.session1Day}`)}
                        <div class="rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-5">
                            <p class="text-sm font-bold text-[var(--bbp-navy)]">Sesi 1: {sch.session1Day}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                {#each sch.session1Slots as slot (slot)}
                                    <span class="rounded-md bg-[var(--bbp-surface)] px-2.5 py-1 text-xs font-semibold text-[var(--bbp-text)]">
                                        {slot}
                                    </span>
                                {/each}
                            </div>
                            <p class="mt-4 text-sm font-bold text-[var(--bbp-navy)]">Sesi 2: {sch.session2Day}</p>
                            <p class="mt-1 text-xs text-[var(--bbp-muted)]">{sch.session2Time}</p>
                        </div>
                    {/each}
                </div>
            </div>
        </section>
    {/if}
</PublicLayout>
