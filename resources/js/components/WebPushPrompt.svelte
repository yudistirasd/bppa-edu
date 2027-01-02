<script lang="ts">
    import { onMount } from 'svelte';
    import { page } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import BellRing from '@lucide/svelte/icons/bell-ring';
    import X from '@lucide/svelte/icons/x';
    import { Button } from '@/components/ui/button';
    import { pwaStore } from '@/lib/pwa.svelte';

    const DISMISS_KEY = 'bbp_webpush_prompt_dismissed';

    let dismissed = $state(false);

    const webpushConfig = $derived(
        (page.props.webpush as { enabled?: boolean; publicKey?: string | null } | null) ?? null,
    );

    onMount(() => {
        try {
            dismissed = sessionStorage.getItem(DISMISS_KEY) === '1';
        } catch {
            dismissed = false;
        }
    });

    const shouldShow = $derived(
        !dismissed &&
            Boolean(webpushConfig?.enabled) &&
            Boolean(webpushConfig?.publicKey) &&
            pwaStore.pushSupported &&
            pwaStore.pushPermission === 'default' &&
            !pwaStore.pushSubscribed,
    );

    function dismiss(): void {
        dismissed = true;
        try {
            sessionStorage.setItem(DISMISS_KEY, '1');
        } catch {
            // Ignore storage errors.
        }
    }

    async function handleEnablePush(): Promise<void> {
        const publicKey = webpushConfig?.publicKey ?? '';
        if (!publicKey) return;

        const ok = await pwaStore.enablePush(publicKey);
        if (ok) {
            toast.success('Notifikasi WebPush aktif!');
            dismissed = true;
        } else if (pwaStore.pushPermission === 'denied') {
            toast.error('Izin notifikasi diblokir browser. Aktifkan lewat pengaturan situs.');
            dismiss();
        } else {
            toast.error('Gagal mengaktifkan notifikasi WebPush.');
        }
    }
</script>

{#if shouldShow}
    <div
        role="dialog"
        aria-label="Aktifkan notifikasi push"
        class="flex items-start gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-3.5 shadow-xl"
    >
        <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#0B3D91]/10 text-[#0B3D91] dark:bg-sky-400/15 dark:text-sky-300">
            <BellRing class="size-5" aria-hidden="true" />
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold text-(--bbp-navy)">Aktifkan Notifikasi Push</p>
            <p class="text-xs text-(--bbp-muted)">
                Terima info absensi dan pembaruan penting secara langsung tanpa delay.
            </p>
            <div class="mt-2 flex items-center gap-2">
                <Button
                    type="button"
                    size="sm"
                    loading={pwaStore.pushBusy}
                    loadingText="Mengaktifkan..."
                    class="h-7 gap-1.5 bg-[#0B3D91] px-2.5 text-xs text-white hover:bg-[#082E70]"
                    onclick={() => void handleEnablePush()}
                >
                    Izinkan Notifikasi
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-7 px-2 text-xs text-(--bbp-muted)"
                    onclick={dismiss}
                >
                    Nanti
                </Button>
            </div>
        </div>
        <button
            type="button"
            onclick={dismiss}
            aria-label="Tutup popup notifikasi"
            class="self-start rounded-md p-1 text-(--bbp-muted) hover:bg-(--bbp-bg) hover:text-(--bbp-text)"
        >
            <X class="size-4" aria-hidden="true" />
        </button>
    </div>
{/if}
