<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import BeritaSection from '@/components/landing/BeritaSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();
</script>

<AppHead title="Berita & Pengumuman - BBP Academy">
    <meta
        name="description"
        content="Berita terbaru, panduan pendaftaran, dan informasi kurikulum dari Berkah Bina Prestasi Academy."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-[var(--bbp-border)] bg-[#0B3D91] py-10 text-white sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                Informasi Resmi
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Berita &amp; Pengumuman
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                Update jadwal gelombang, panduan peserta, dan informasi penting seputar kursus.
            </p>
        </div>
    </section>

    <BeritaSection posts={landingContent?.blogPosts} />
</PublicLayout>
