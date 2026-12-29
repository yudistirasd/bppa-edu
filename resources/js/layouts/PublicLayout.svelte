<script lang="ts">
    import { onMount } from 'svelte';
    import { cubicOut } from 'svelte/easing';
    import { slide } from 'svelte/transition';
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AnnouncementBar from '@/components/landing/AnnouncementBar.svelte';
    import HelpdeskAndFooter from '@/components/landing/HelpdeskAndFooter.svelte';
    import LandingNavbar from '@/components/landing/LandingNavbar.svelte';
    import { resolveActiveWave } from '@/lib/wave-announcement';
    import type {
        AcademyBrand,
        HelpdeskData,
        LandingContent,
        SectionWrapper,
        Wave,
    } from '@/data/landing';

    let {
        landingContent,
        brand,
        waves,
        helpdesk,
        announcementAfterHero = false,
        children,
    }: {
        landingContent?: LandingContent;
        brand?: AcademyBrand;
        waves?: SectionWrapper<Wave[]>;
        helpdesk?: HelpdeskData;
        announcementAfterHero?: boolean;
        children?: Snippet;
    } = $props();

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));
    const sections = $derived(landingContent?.sections);
    const resolvedBrand = $derived(brand ?? sections?.brand?.payload);
    const resolvedWaves = $derived(waves ?? sections?.waves);
    const activeWave = $derived(resolveActiveWave(resolvedWaves?.payload));
    const resolvedHelpdesk = $derived(helpdesk ?? sections?.helpdesk?.payload);

    let passedHero = $state(false);
    const showAnnouncement = $derived(
        (resolvedWaves?.is_visible ?? true) &&
            Boolean(activeWave) &&
            (!announcementAfterHero || passedHero),
    );

    onMount(() => {
        if (!announcementAfterHero) return;

        const heroEl = document.querySelector<HTMLElement>('[data-hero-section]');
        if (!heroEl) {
            passedHero = true;
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                passedHero =
                    !entry.isIntersecting && entry.boundingClientRect.top < 0;
            },
            {
                threshold: 0,
            },
        );

        observer.observe(heroEl);

        return () => observer.disconnect();
    });
</script>

<div
    id="top"
    class="flex min-h-screen flex-col overflow-x-clip bg-(--bbp-bg) text-(--bbp-text) antialiased"
>
    <div class="sticky top-0 z-40">
        {#if showAnnouncement}
            <div transition:slide={{ duration: 220, easing: cubicOut }}>
                <AnnouncementBar wave={activeWave} />
            </div>
        {/if}
        <LandingNavbar {isAuthenticated} brand={resolvedBrand} />
    </div>

    <main class="flex-1">
        {@render children?.()}
    </main>

    <HelpdeskAndFooter
        {isAuthenticated}
        brand={resolvedBrand}
        helpdeskData={resolvedHelpdesk}
    />
</div>
