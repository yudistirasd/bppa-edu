<script lang="ts">
    import { onMount } from 'svelte';
    import Download from '@lucide/svelte/icons/download';
    import X from '@lucide/svelte/icons/x';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { pwaStore } from '@/lib/pwa.svelte';

    const DISMISS_KEY = 'bbp_pwa_prompt_dismissed';

    let dismissed = $state(false);
    let iosGuideOpen = $state(false);

    onMount(() => {
        try {
            dismissed = sessionStorage.getItem(DISMISS_KEY) === '1';
        } catch {
            dismissed = false;
        }
    });

    const shouldShow = $derived(
        !dismissed &&
            !pwaStore.isInstalled &&
            (pwaStore.canInstall || pwaStore.isIosInstallable),
    );

    function dismiss(): void {
        dismissed = true;
        try {
            sessionStorage.setItem(DISMISS_KEY, '1');
        } catch {
            // Ignore storage errors.
        }
    }

    async function handleInstall(): Promise<void> {
        if (pwaStore.canInstall) {
            const outcome = await pwaStore.promptInstall();
            if (outcome === 'dismissed') {
                dismiss();
            }
            return;
        }

        if (pwaStore.isIosInstallable) {
            iosGuideOpen = true;
        }
    }
</script>

{#if shouldShow}
    <div
        role="dialog"
        aria-label="Install aplikasi BBP Academy"
        class="flex items-center gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-3.5 shadow-xl"
    >
        <img
            src="/android-chrome-192x192.png"
            alt="Ikon BBP Academy"
            class="size-11 shrink-0 rounded-lg border border-(--bbp-border) object-cover"
        />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold text-(--bbp-navy)">Install BBP Academy</p>
            <p class="text-xs text-(--bbp-muted)">
                Akses portal &amp; absensi lebih cepat dari layar utama.
            </p>
            <div class="mt-2 flex items-center gap-2">
                <Button
                    type="button"
                    size="sm"
                    class="h-7 gap-1.5 bg-[#0B3D91] px-2.5 text-xs text-white hover:bg-[#082E70]"
                    onclick={handleInstall}
                >
                    <Download class="size-3.5" aria-hidden="true" />
                    Install Sekarang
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
            aria-label="Tutup popup install"
            class="self-start rounded-md p-1 text-(--bbp-muted) hover:bg-(--bbp-bg) hover:text-(--bbp-text)"
        >
            <X class="size-4" aria-hidden="true" />
        </button>
    </div>
{/if}

<Dialog bind:open={iosGuideOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogTitle>Install BBP Academy di iPhone / iPad</DialogTitle>
        <DialogDescription>
            Untuk memasang aplikasi <strong>BBP Academy</strong> ke layar utama perangkat iOS Anda:
        </DialogDescription>
        <ol class="list-decimal space-y-1.5 pl-5 text-sm text-(--bbp-text)">
            <li>Ketuk ikon <strong>Bagikan (Share)</strong> di bar Safari.</li>
            <li>Gulir ke bawah lalu pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.</li>
            <li>Ketuk <strong>Tambah (Add)</strong> untuk menyelesaikan pemasangan.</li>
        </ol>
        <DialogFooter>
            <Button type="button" onclick={() => (iosGuideOpen = false)}>Mengerti</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
