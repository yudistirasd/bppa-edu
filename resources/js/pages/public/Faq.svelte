<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import FaqSection from '@/components/landing/FaqSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const sections = $derived(landingContent?.sections);
</script>

<AppHead title="FAQ - BBP Academy">
    <meta
        name="description"
        content="Pertanyaan yang sering diajukan seputar pendaftaran, investasi, jadwal, dan pelaksanaan kursus di Berkah Bina Prestasi Academy."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-(--bbp-border) bg-[#0B3D91] py-10 text-white sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                Pusat Bantuan
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Pertanyaan yang Sering Diajukan
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                Jawaban atas pertanyaan umum calon peserta dan orang tua seputar pendaftaran, investasi, dan pelaksanaan kelas.
            </p>
        </div>
    </section>

    <FaqSection items={sections?.faqs?.payload} />
</PublicLayout>
