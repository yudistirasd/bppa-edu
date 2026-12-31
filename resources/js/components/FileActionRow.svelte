<script lang="ts">
    import type { Snippet } from 'svelte';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import FileText from '@lucide/svelte/icons/file-text';
    import FilePreviewDialog from '@/components/FilePreviewDialog.svelte';

    let {
        fileName,
        label,
        downloadUrl,
        previewUrl,
        downloadName,
        showPreview = true,
        variant = 'card',
        onpreview,
        trailing,
        class: className = '',
    }: {
        fileName: string;
        label?: string;
        downloadUrl: string;
        previewUrl?: string | null;
        downloadName?: string;
        showPreview?: boolean;
        variant?: 'card' | 'surface' | 'plain';
        onpreview?: () => void;
        trailing?: Snippet;
        class?: string;
    } = $props();

    let internalPreviewOpen = $state(false);

    const resolvedPreviewUrl = $derived(previewUrl ?? downloadUrl);

    const containerClasses = $derived.by(() => {
        if (variant === 'plain') {
            return 'flex flex-wrap items-center justify-between gap-2 text-xs';
        }
        if (variant === 'surface') {
            return 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-surface) px-3 py-2 text-xs';
        }
        return 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2.5 text-xs';
    });

    function handlePreview(): void {
        if (onpreview) {
            onpreview();
            return;
        }
        internalPreviewOpen = true;
    }
</script>

<div class="{containerClasses} {className}">
    <div class="flex min-w-0 flex-1 items-center gap-2">
        <FileText class="size-3.5 shrink-0 text-(--bbp-muted)" aria-hidden="true" />
        <span class="truncate font-medium text-(--bbp-text)" title={fileName}>
            {#if label}
                <span class="text-(--bbp-muted)">{label}:</span>
            {/if}
            {fileName}
        </span>
    </div>

    <div class="flex shrink-0 items-center gap-2">
        {#if showPreview && resolvedPreviewUrl}
            <button
                type="button"
                onclick={handlePreview}
                aria-label={`Lihat ${fileName}`}
                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-2.5 text-xs font-medium text-(--bbp-text) transition-colors hover:border-(--bbp-navy)/40 hover:bg-(--bbp-navy)/5 hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
            >
                <Eye class="size-3.5" aria-hidden="true" />
                Lihat
            </button>
        {/if}

        <a
            href={downloadUrl}
            download={downloadName}
            aria-label={`Unduh ${fileName}`}
            class="inline-flex h-8 items-center gap-1.5 rounded-md bg-[#0B3D91] px-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) focus-visible:ring-offset-1"
        >
            <Download class="size-3.5" aria-hidden="true" />
            Unduh
        </a>

        {#if trailing}
            {@render trailing()}
        {/if}
    </div>
</div>

{#if showPreview && !onpreview}
    <FilePreviewDialog
        bind:open={internalPreviewOpen}
        title={label ?? 'Pratinjau Berkas'}
        {fileName}
        url={resolvedPreviewUrl}
    />
{/if}
