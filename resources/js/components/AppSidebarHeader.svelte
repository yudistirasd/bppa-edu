<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Bell from '@lucide/svelte/icons/bell';
    import CheckCheck from '@lucide/svelte/icons/check-check';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { notificationStore, type AppNotification } from '@/lib/notifications.svelte';
    import { formatDateTime } from '@/lib/registration';
    import { themeState } from '@/lib/theme.svelte';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');
    let notifOpen = $state(false);
    let notifWrapper = $state<HTMLDivElement | null>(null);

    function toggleTheme(): void {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }

    function openNotification(item: AppNotification): void {
        notifOpen = false;
        void notificationStore.markAsRead(item.id);
        router.visit(item.action_url);
    }

    function handleWindowClick(e: MouseEvent): void {
        if (notifOpen && notifWrapper && !notifWrapper.contains(e.target as Node)) {
            notifOpen = false;
        }
    }
</script>

<svelte:window
    onclick={handleWindowClick}
    onkeydown={(e) => {
        if (notifOpen && e.key === 'Escape') notifOpen = false;
    }}
/>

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
        <div class="relative" bind:this={notifWrapper}>
            <button
                type="button"
                onclick={() => (notifOpen = !notifOpen)}
                aria-label="Notifikasi"
                aria-expanded={notifOpen}
                class="relative inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) transition-colors hover:border-(--bbp-blue)/50 hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
            >
                <Bell class="size-4" aria-hidden="true" />
                {#if notificationStore.unreadCount > 0}
                    <span
                        class="absolute -top-1.5 -right-1.5 inline-flex min-w-4 items-center justify-center rounded-full bg-[#0B3D91] px-1 text-[10px] font-bold text-white"
                    >
                        {notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount}
                    </span>
                {/if}
            </button>

            {#if notifOpen}
                <div
                    role="dialog"
                    aria-label="Daftar notifikasi belum dibaca"
                    class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-(--bbp-border) bg-(--bbp-surface) shadow-lg sm:w-96"
                >
                    <div class="flex items-center justify-between border-b border-(--bbp-border) px-4 py-2.5">
                        <span class="text-xs font-bold text-(--bbp-navy)">
                            Notifikasi ({notificationStore.unreadCount})
                        </span>
                        {#if notificationStore.unreadCount > 0}
                            <button
                                type="button"
                                onclick={() => void notificationStore.markAllAsRead()}
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-(--bbp-blue) hover:underline"
                            >
                                <CheckCheck class="size-3.5" aria-hidden="true" />
                                Tandai semua dibaca
                            </button>
                        {/if}
                    </div>

                    {#if notificationStore.items.length === 0}
                        <div class="p-6 text-center text-xs text-(--bbp-muted)">
                            Belum ada notifikasi.
                        </div>
                    {:else}
                        <div class="max-h-80 divide-y divide-(--bbp-border) overflow-y-auto">
                            {#each notificationStore.items as item (item.id)}
                                <button
                                    type="button"
                                    onclick={() => openNotification(item)}
                                    class="flex w-full flex-col gap-1 px-4 py-3 text-left transition-colors hover:bg-(--bbp-bg) {item.is_read
                                        ? 'opacity-70'
                                        : 'bg-[#0B3D91]/5 dark:bg-sky-400/5'}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="flex items-center gap-1.5 text-xs font-bold text-(--bbp-text)">
                                            {#if !item.is_read}
                                                <span class="size-1.5 shrink-0 rounded-full bg-[#0B3D91] dark:bg-sky-400" aria-hidden="true"></span>
                                            {/if}
                                            {item.title}
                                        </span>
                                        <span class="shrink-0 text-[10px] text-(--bbp-muted)">
                                            {formatDateTime(item.created_at)}
                                        </span>
                                    </div>
                                    <p class="text-xs leading-relaxed text-(--bbp-muted)">{item.message}</p>
                                </button>
                            {/each}
                        </div>
                    {/if}
                </div>
            {/if}
        </div>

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
