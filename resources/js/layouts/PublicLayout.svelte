<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AnnouncementBar from '@/components/landing/AnnouncementBar.svelte';
    import HelpdeskAndFooter from '@/components/landing/HelpdeskAndFooter.svelte';
    import LandingNavbar from '@/components/landing/LandingNavbar.svelte';
    import type {
        AcademyBrand,
        AnnouncementData,
        HelpdeskData,
        LandingContent,
        SectionWrapper,
    } from '@/data/landing';

    let {
        landingContent,
        brand,
        announcement,
        helpdesk,
        children,
    }: {
        landingContent?: LandingContent;
        brand?: AcademyBrand;
        announcement?: SectionWrapper<AnnouncementData>;
        helpdesk?: HelpdeskData;
        children?: Snippet;
    } = $props();

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));
    const sections = $derived(landingContent?.sections);
    const resolvedBrand = $derived(brand ?? sections?.brand?.payload);
    const resolvedAnnouncement = $derived(announcement ?? sections?.announcement);
    const resolvedHelpdesk = $derived(helpdesk ?? sections?.helpdesk?.payload);
</script>

<div
    id="top"
    class="flex min-h-screen flex-col overflow-x-clip bg-[var(--bbp-bg)] text-[var(--bbp-text)] antialiased"
>
    <div class="sticky top-0 z-40">
        {#if resolvedAnnouncement?.is_visible ?? true}
            <AnnouncementBar announcementData={resolvedAnnouncement?.payload} />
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
