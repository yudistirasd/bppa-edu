<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FomoCountdownSection from '@/components/landing/FomoCountdownSection.svelte';
    import HeroSection from '@/components/landing/HeroSection.svelte';
    import ReviewsSection from '@/components/landing/ReviewsSection.svelte';
    import WaveTimelineSection from '@/components/landing/WaveTimelineSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));
    const sections = $derived(landingContent?.sections);
    const activeWave = $derived(
        sections?.waves?.payload?.find((w) => w.status === 'Dibuka') ??
            sections?.waves?.payload?.[0],
    );
</script>

<AppHead
    title="Berkah Bina Prestasi Academy - Kursus Komputer, Desain, IoT & Robotik"
>
    <meta
        name="description"
        content="Berkah Bina Prestasi Academy menyediakan kursus Microsoft Office, Desain Canva, Google Workspace, IoT ESP32, dan Robotik Arduino untuk usia minimal 9 tahun dengan garansi dibimbing sampai bisa."
    />
</AppHead>

<PublicLayout {landingContent} announcementAfterHero={true}>
    <HeroSection
        {isAuthenticated}
        brand={sections?.brand?.payload}
        slides={sections?.hero_slides?.payload}
    />

    {#if sections?.announcement?.is_visible ?? true}
        <FomoCountdownSection
            {isAuthenticated}
            announcementData={sections?.announcement?.payload}
            {activeWave}
        />
    {/if}

    {#if sections?.waves?.is_visible ?? true}
        <WaveTimelineSection wavesData={sections?.waves?.payload} />
    {/if}

    {#if sections?.reviews?.is_visible ?? true}
        <ReviewsSection reviewsData={sections?.reviews?.payload} />
    {/if}
</PublicLayout>
