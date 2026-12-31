<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FomoCountdownSection from '@/components/landing/FomoCountdownSection.svelte';
    import HeroSection from '@/components/landing/HeroSection.svelte';
    import MerchandiseSection from '@/components/landing/MerchandiseSection.svelte';
    import ReviewsSection from '@/components/landing/ReviewsSection.svelte';
    import WaveTimelineSection from '@/components/landing/WaveTimelineSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import { resolveActiveWave } from '@/lib/wave-announcement';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));
    const sections = $derived(landingContent?.sections);
    const activeWave = $derived(resolveActiveWave(sections?.waves?.payload));
</script>

<AppHead rawTitle="Berkah Bina Prestasi Academy - Kursus Komputer, Desain, IoT & Robotik di Bekasi">
    <meta
        name="description"
        content="Kursus Komputer, Desain Grafis, Pemrograman, IoT, dan Robotik bersertifikat di Tarumajaya, Bekasi. Program tatap muka untuk usia 9 tahun hingga dewasa dengan proyek akhir dan transkrip nilai resmi."
    />
    <meta
        property="og:title"
        content="Berkah Bina Prestasi Academy - Kursus Komputer, Desain, IoT & Robotik di Bekasi"
    />
    <meta
        property="og:description"
        content="Lembaga kursus dan pelatihan IT, Desain, IoT & Robotik resmi di Mutiara Gading City, Tarumajaya, Kabupaten Bekasi."
    />
    <meta property="og:url" content="https://bbpedu.com" />
    <meta property="og:type" content="website" />
    <link rel="canonical" href="https://bbpedu.com" />
</AppHead>

<PublicLayout {landingContent} announcementAfterHero={true}>
    <HeroSection
        {isAuthenticated}
        brand={sections?.brand?.payload}
        slides={sections?.hero_slides?.payload}
    />

    {#if (sections?.waves?.is_visible ?? true) && activeWave}
        <FomoCountdownSection {isAuthenticated} {activeWave} />
    {/if}

    {#if sections?.waves?.is_visible ?? true}
        <WaveTimelineSection wavesData={sections?.waves?.payload} />
    {/if}

    {#if sections?.merchandise?.is_visible ?? true}
        <MerchandiseSection merchandiseData={sections?.merchandise?.payload} />
    {/if}

    {#if sections?.reviews?.is_visible ?? true}
        <ReviewsSection reviewsData={sections?.reviews?.payload} />
    {/if}
</PublicLayout>
