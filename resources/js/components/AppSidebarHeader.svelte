<script lang="ts">
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { themeState } from '@/lib/theme.svelte';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');

    function toggleTheme(): void {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }
</script>

<header
    class="flex h-16 shrink-0 items-center justify-between gap-2 rounded-t-xl border-b border-(--bbp-border)/80 bg-(--bbp-bg) px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
>
    <div class="flex min-w-0 items-center gap-2">
        <SidebarTrigger class="-ml-1" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <Breadcrumbs {breadcrumbs} />
        {/if}
    </div>

    <div class="flex shrink-0 items-center gap-2">
        <button
            type="button"
            onclick={toggleTheme}
            aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'}
            title={isDark ? 'Mode Terang' : 'Mode Gelap'}
            class="inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) transition-colors hover:border-(--bbp-blue)/50 hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
        >
            {#if isDark}
                <Sun class="size-4" aria-hidden="true" />
            {:else}
                <Moon class="size-4" aria-hidden="true" />
            {/if}
        </button>
    </div>
</header>
