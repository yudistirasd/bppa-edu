<script lang="ts">
    import Download from '@lucide/svelte/icons/download';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import FileText from '@lucide/svelte/icons/file-text';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';

    let {
        open = $bindable(false),
        title = 'Pratinjau Berkas',
        fileName = null,
        url = null,
    }: {
        open?: boolean;
        title?: string;
        fileName?: string | null;
        url?: string | null;
    } = $props();

    const inlineUrl = $derived.by(() => {
        if (!url) return null;
        return url.includes('?') ? `${url}&inline=1` : `${url}?inline=1`;
    });

    const isImage = $derived.by(() => {
        const target = (fileName ?? url ?? '').toLowerCase();
        return /\.(jpg|jpeg|png|webp|gif)(\?|$)/.test(target);
    });

    const isPdf = $derived.by(() => {
        const target = (fileName ?? url ?? '').toLowerCase();
        return /\.pdf(\?|$)/.test(target) || !/\.[a-z0-9]{2,5}(\?|$)/.test(target);
    });
</script>

<Dialog bind:open>
    <DialogContent class="flex max-h-[92vh] flex-col gap-3 sm:max-w-4xl">
        <div>
            <DialogTitle>{title}</DialogTitle>
            {#if fileName}
                <DialogDescription class="truncate">{fileName}</DialogDescription>
            {/if}
        </div>

        {#if inlineUrl}
            <div class="min-h-80 flex-1 overflow-hidden rounded-lg border border-(--bbp-border) bg-slate-100 dark:bg-slate-900">
                {#if isImage}
                    <div class="flex max-h-[68vh] items-center justify-center overflow-auto p-3">
                        <img
                            src={inlineUrl}
                            alt={fileName ?? title}
                            class="max-h-[64vh] w-auto rounded object-contain"
                        />
                    </div>
                {:else if isPdf}
                    <iframe
                        src={inlineUrl}
                        title={fileName ?? title}
                        class="h-[68vh] w-full border-0 bg-white"
                    ></iframe>
                {:else}
                    <div class="flex min-h-80 flex-col items-center justify-center gap-2 p-8 text-center text-sm text-(--bbp-muted)">
                        <FileText class="size-10 opacity-60" aria-hidden="true" />
                        <p>Pratinjau langsung tidak tersedia untuk format file ini. Silakan unduh untuk membukanya.</p>
                    </div>
                {/if}
            </div>
        {/if}

        <DialogFooter class="gap-2 sm:justify-between">
            <div class="flex flex-wrap gap-2">
                {#if inlineUrl}
                    <a
                        href={inlineUrl}
                        target="_blank"
                        rel="noopener"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-input bg-background px-3 text-xs font-medium hover:bg-accent"
                    >
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                        Buka di Tab Baru
                    </a>
                {/if}
                {#if url}
                    <a
                        href={url}
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-input bg-background px-3 text-xs font-medium hover:bg-accent"
                    >
                        <Download class="size-3.5" aria-hidden="true" />
                        Unduh
                    </a>
                {/if}
            </div>
            <Button type="button" onclick={() => (open = false)}>Tutup</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
