<script lang="ts">
    import type { Snippet } from 'svelte';
    import { onMount } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    let isNavigating = $state(false);
    let pendingRequests = 0;

    onMount(() => {
        const removeStart = router.on('start', () => {
            pendingRequests += 1;
            isNavigating = true;
        });

        const removeFinish = router.on('finish', () => {
            pendingRequests = Math.max(0, pendingRequests - 1);
            if (pendingRequests === 0) {
                isNavigating = false;
            }
        });

        return () => {
            removeStart();
            removeFinish();
        };
    });
</script>

<AppShell variant="sidebar">
    <AppSidebar />
    <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
        {#if isNavigating}
            <div
                aria-hidden="true"
                class="pointer-events-none fixed inset-x-0 top-0 z-100 h-1.5 bg-[#0B3D91]/25 dark:bg-sky-400/20"
            >
                <div class="h-full w-full animate-pulse bg-linear-to-r from-[#0B3D91] via-amber-400 to-[#0B3D91] shadow-[0_2px_10px_rgba(245,158,11,0.5)] dark:from-sky-400 dark:via-amber-300 dark:to-sky-400 dark:shadow-[0_2px_12px_rgba(252,211,77,0.55)]"></div>
            </div>
        {/if}

        <AppSidebarHeader {breadcrumbs} />
        {@render children?.()}
    </AppContent>
    <Toaster />
</AppShell>
