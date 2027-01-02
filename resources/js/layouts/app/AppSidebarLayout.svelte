<script lang="ts">
    import type { Snippet } from 'svelte';
    import { onMount } from 'svelte';
    import { page, router } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import AppContent from '@/components/AppContent.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import PwaInstallPrompt from '@/components/PwaInstallPrompt.svelte';
    import WebPushPrompt from '@/components/WebPushPrompt.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import { notificationStore, type AppNotification } from '@/lib/notifications.svelte';
    import { pwaStore } from '@/lib/pwa.svelte';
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

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));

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

    $effect(() => {
        if (!isAuthenticated) return;

        pwaStore.init();

        const DEFAULT_POLL_INTERVAL_MS = 15_000;
        const parsedPollInterval = Number(import.meta.env.VITE_NOTIFICATION_POLL_INTERVAL_MS);
        const POLL_INTERVAL_MS =
            Number.isFinite(parsedPollInterval) && parsedPollInterval > 0
                ? parsedPollInterval
                : DEFAULT_POLL_INTERVAL_MS;
        let seenIds = new Set<string>();
        let initialized = false;
        let inFlight = false;
        let abortController: AbortController | null = null;

        function logPolling(message: string, data?: unknown, level: 'info' | 'warn' = 'info'): void {
            const style = document.hidden
                ? 'color: #d97706; font-weight: 700;'
                : 'color: #059669; font-weight: 700;';
            if (data !== undefined) {
                console[level](`%c[Notif]%c ${message}`, style, 'color: inherit;', data);
            } else {
                console[level](`%c[Notif]%c ${message}`, style, 'color: inherit;');
            }
        }

        async function checkNotifications(reason: 'init' | 'interval' | 'visibility' | 'focus'): Promise<void> {
            if (document.hidden) {
                logPolling(`Jeda (${reason})`);
                return;
            }
            if (inFlight) return;

            inFlight = true;
            abortController = new AbortController();

            try {
                const res = await fetch('/notifications/unread', {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: abortController.signal,
                });

                if (!res.ok) {
                    logPolling(`HTTP ${res.status}`, undefined, 'warn');
                    return;
                }

                const data = (await res.json()) as {
                    unread_count?: number;
                    notifications?: AppNotification[];
                };

                const rows = data.notifications ?? [];
                const unreadRows = rows.filter((r) => !r.is_read);
                const unreadCount = data.unread_count ?? unreadRows.length;
                notificationStore.set(unreadCount, rows);

                if (!initialized) {
                    seenIds = new Set(unreadRows.map((r) => r.id));
                    initialized = true;
                    logPolling(`Siap (${unreadCount} belum dibaca)`);
                    return;
                }

                const fresh = unreadRows.filter((r) => !seenIds.has(r.id));
                seenIds = new Set(unreadRows.map((r) => r.id));

                if (fresh.length === 0) {
                    logPolling(`Cek (${reason}): 0 baru`);
                    return;
                }

                logPolling(
                    `+${fresh.length} baru`,
                    fresh.map((n) => `${n.title}: ${n.message}`),
                );

                for (const item of fresh) {
                    showNotificationToast(item);
                }

                const path = window.location.pathname;
                if (
                    path.startsWith('/peserta/pendaftaran') ||
                    path.startsWith('/peserta/kelas') ||
                    path.startsWith('/admin/registrations') ||
                    path.startsWith('/admin/final-projects')
                ) {
                    router.reload();
                }
            } catch (err) {
                if ((err as { name?: string })?.name !== 'AbortError') {
                    logPolling('Error polling', err, 'warn');
                }
            } finally {
                inFlight = false;
                abortController = null;
            }
        }

        function showNotificationToast(item: AppNotification): void {
            const opts = {
                description: item.message,
                action: {
                    label: 'Lihat',
                    onClick: () => {
                        void notificationStore.markAsRead(item.id);
                        router.visit(item.action_url);
                    },
                },
            };

            if (item.variant === 'success') {
                toast.success(item.title, opts);
            } else if (item.variant === 'warning') {
                toast.warning(item.title, opts);
            } else {
                toast.info(item.title, opts);
            }
        }

        function handleSwMessage(event: MessageEvent): void {
            const data = event.data as { type?: string; payload?: AppNotification } | null;
            if (data?.type !== 'PUSH_NOTIFICATION' || !data.payload?.id) return;

            const incoming = data.payload;
            if (seenIds.has(incoming.id)) return;
            seenIds.add(incoming.id);

            const inserted = notificationStore.prepend(incoming);
            if (inserted) {
                showNotificationToast(incoming);
            }
        }

        const usePushOnly = pwaStore.pushSubscribed;
        logPolling(usePushOnly ? 'Mode WebPush aktif (polling interval nonaktif)' : `Mulai (${POLL_INTERVAL_MS / 1000}s)`);
        void checkNotifications('init');

        const timer = usePushOnly
            ? null
            : window.setInterval(() => {
                  void checkNotifications('interval');
              }, POLL_INTERVAL_MS);

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', handleSwMessage);
        }

        const handleVisibility = () => {
            if (document.hidden) {
                logPolling('Jeda (tab tidak aktif)');
            } else {
                logPolling('Aktif kembali');
                void checkNotifications('visibility');
            }
        };

        const handleFocus = () => {
            if (!document.hidden && !pwaStore.pushSubscribed) {
                void checkNotifications('focus');
            }
        };

        document.addEventListener('visibilitychange', handleVisibility);
        window.addEventListener('focus', handleFocus);

        return () => {
            if (timer !== null) {
                window.clearInterval(timer);
            }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.removeEventListener('message', handleSwMessage);
            }
            document.removeEventListener('visibilitychange', handleVisibility);
            window.removeEventListener('focus', handleFocus);
            abortController?.abort();
            logPolling('Stop');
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
    {#if isAuthenticated}
        <div class="fixed inset-x-3 bottom-3 z-50 mx-auto flex max-w-md flex-col gap-2.5 sm:inset-x-auto sm:right-5 sm:bottom-5 sm:w-96">
            <WebPushPrompt />
            <PwaInstallPrompt />
        </div>
    {/if}
    <Toaster />
</AppShell>
