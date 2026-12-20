<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import BenefitsSection from '@/components/landing/BenefitsSection.svelte';
    import FacilitiesAndRequirementsSection from '@/components/landing/FacilitiesAndRequirementsSection.svelte';
    import FaqSection from '@/components/landing/FaqSection.svelte';
    import InstructorsSection from '@/components/landing/InstructorsSection.svelte';
    import ReviewsSection from '@/components/landing/ReviewsSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const sections = $derived(landingContent?.sections);
</script>

<AppHead title="Tentang, Fasilitas & Instruktur - BBP Academy">
    <meta
        name="description"
        content="Profil Berkah Bina Prestasi Academy, fasilitas peserta, benefit resmi, instruktur, ulasan, dan pertanyaan umum."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-[var(--bbp-border)] bg-[#0B3D91] py-10 text-white sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                Profil Lembaga
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Tentang BBP Academy
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                {sections?.brand?.payload?.tagline ?? 'Investasi Terjangkau, Pelayanan Ramah dan Kualitas Terjamin'}.
            </p>
        </div>
    </section>

    {#if sections?.facilities_requirements?.is_visible ?? true}
        <FacilitiesAndRequirementsSection
            brand={sections?.brand?.payload}
            facilitiesList={sections?.facilities_requirements?.payload?.facilities}
            requirementsList={sections?.facilities_requirements?.payload?.requirements}
        />
    {/if}

    <BenefitsSection />

    {#if sections?.instructors?.is_visible ?? true}
        <InstructorsSection instructorsList={sections?.instructors?.payload} />
    {/if}

    {#if sections?.reviews?.is_visible ?? true}
        <ReviewsSection reviewsData={sections?.reviews?.payload} />
    {/if}

    {#if sections?.faqs?.is_visible ?? true}
        <FaqSection items={sections?.faqs?.payload} />
    {/if}
</PublicLayout>
