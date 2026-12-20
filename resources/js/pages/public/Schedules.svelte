<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import ScheduleSection from '@/components/landing/ScheduleSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const sections = $derived(landingContent?.sections);
</script>

<AppHead title="Jadwal Kursus - BBP Academy">
    <meta
        name="description"
        content="Jadwal kelas offline mingguan di Berkah Bina Prestasi Academy."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-[var(--bbp-border)] bg-[#0B3D91] py-10 text-white sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                Jadwal Tatap Muka
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Jadwal Kursus
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                Pilihan hari dan sesi kelas offline untuk setiap program di BBP Academy.
            </p>
        </div>
    </section>

    <ScheduleSection
        schedules={landingContent?.schedules}
        info={sections?.schedule_info?.payload}
    />
</PublicLayout>
