<script lang="ts">
    import { onDestroy } from 'svelte';
    import FileIcon from '@lucide/svelte/icons/file';
    import FileArchive from '@lucide/svelte/icons/file-archive';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import FileText from '@lucide/svelte/icons/file-text';
    import ImagePlus from '@lucide/svelte/icons/image-plus';
    import LoaderCircle from '@lucide/svelte/icons/loader-circle';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import UploadCloud from '@lucide/svelte/icons/upload-cloud';
    import X from '@lucide/svelte/icons/x';
    import ZoomIn from '@lucide/svelte/icons/zoom-in';
    import ZoomOut from '@lucide/svelte/icons/zoom-out';

    interface PreviewItem {
        id: string;
        file: File;
        isImage: boolean;
        previewUrl: string | null;
    }

    let {
        label,
        hint,
        accept = '',
        multiple = false,
        maxSizeMb = 5,
        maxFiles = 10,
        disabled = false,
        uploading = false,
        error,
        existingUrl = null,
        existingName = null,
        previewAspectClass = 'aspect-[16/10]',
        files = $bindable<File[]>([]),
        onchange,
    }: {
        label?: string;
        hint?: string;
        accept?: string;
        multiple?: boolean;
        maxSizeMb?: number;
        maxFiles?: number;
        disabled?: boolean;
        uploading?: boolean;
        error?: string | null;
        existingUrl?: string | null;
        existingName?: string | null;
        previewAspectClass?: string;
        files?: File[];
        onchange?: (selected: File[]) => void;
    } = $props();

    const MIN_ZOOM = 0.5;
    const MAX_ZOOM = 3;
    const ZOOM_STEP = 0.25;

    let inputEl = $state<HTMLInputElement | null>(null);
    let dragging = $state(false);
    let clientError = $state<string | null>(null);
    let previewModal = $state<{
        open: boolean;
        url: string;
        title: string;
        subtitle: string;
        zoom: number;
    }>({
        open: false,
        url: '',
        title: '',
        subtitle: '',
        zoom: 1,
    });
    let objectUrls = new Map<File, string>();

    function openPreview(url: string, title: string, subtitle = ''): void {
        previewModal = { open: true, url, title, subtitle, zoom: 1 };
    }

    function closePreview(): void {
        previewModal = { ...previewModal, open: false, zoom: 1 };
    }

    function zoomIn(): void {
        previewModal.zoom = Math.min(
            MAX_ZOOM,
            Number((previewModal.zoom + ZOOM_STEP).toFixed(2)),
        );
    }

    function zoomOut(): void {
        previewModal.zoom = Math.max(
            MIN_ZOOM,
            Number((previewModal.zoom - ZOOM_STEP).toFixed(2)),
        );
    }

    function resetZoom(): void {
        previewModal.zoom = 1;
    }

    function handleLightboxKeydown(event: KeyboardEvent): void {
        if (!previewModal.open) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closePreview();
        } else if (event.key === '+' || event.key === '=') {
            event.preventDefault();
            zoomIn();
        } else if (event.key === '-') {
            event.preventDefault();
            zoomOut();
        } else if (event.key === '0') {
            event.preventDefault();
            resetZoom();
        }
    }

    function handleLightboxWheel(event: WheelEvent): void {
        event.preventDefault();
        if (event.deltaY < 0) {
            zoomIn();
        } else {
            zoomOut();
        }
    }

    const items = $derived.by<PreviewItem[]>(() =>
        files.map((file, index) => {
            const isImage = isImageFile(file);
            let previewUrl: string | null = null;
            if (isImage) {
                previewUrl = objectUrls.get(file) ?? null;
                if (!previewUrl) {
                    previewUrl = URL.createObjectURL(file);
                    objectUrls.set(file, previewUrl);
                }
            }
            return {
                id: `${file.name}-${file.size}-${index}`,
                file,
                isImage,
                previewUrl,
            };
        }),
    );

    const activeError = $derived(clientError || error || null);
    const isBusy = $derived(disabled || uploading);
    const hasSingleFile = $derived(
        !multiple && (items.length > 0 || Boolean(existingUrl || existingName)),
    );
    const hasOnlyImages = $derived(
        accept !== '' &&
            accept
                .split(',')
                .map((s) => s.trim().toLowerCase())
                .every((token) =>
                    token.startsWith('image/') ||
                    ['.jpg', '.jpeg', '.png', '.webp', '.gif', '.svg'].includes(
                        token,
                    ),
                ),
    );

    function isImageFile(file: File): boolean {
        if (file.type.startsWith('image/')) return true;
        return /\.(jpe?g|png|webp|gif|svg)$/i.test(file.name);
    }

    function isExistingImage(url: string | null, name: string | null): boolean {
        if (!url) return false;
        const target = `${name ?? ''} ${url}`.split('?')[0];
        return /\.(jpe?g|png|webp|gif|svg)$/i.test(target) || hasOnlyImages;
    }

    function formatBytes(bytes: number): string {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    function matchesAccept(file: File): boolean {
        if (!accept.trim()) return true;
        const tokens = accept
            .split(',')
            .map((t) => t.trim().toLowerCase())
            .filter(Boolean);
        const fileName = file.name.toLowerCase();
        const fileType = file.type.toLowerCase();

        return tokens.some((token) => {
            if (token.startsWith('.')) {
                return fileName.endsWith(token);
            }
            if (token.endsWith('/*')) {
                const prefix = token.slice(0, -1);
                return fileType.startsWith(prefix);
            }
            return fileType === token;
        });
    }

    function getNonImageIcon(fileName: string) {
        const lower = fileName.toLowerCase();
        if (/\.(zip|rar|7z|tar|gz)$/i.test(lower)) return FileArchive;
        if (/\.(xls|xlsx|csv)$/i.test(lower)) return FileSpreadsheet;
        if (/\.(pdf|doc|docx|ppt|pptx|txt)$/i.test(lower)) return FileText;
        return FileIcon;
    }

    function revokeUnusedUrls(keep: File[]): void {
        const keepSet = new Set(keep);
        for (const [file, url] of objectUrls.entries()) {
            if (!keepSet.has(file)) {
                URL.revokeObjectURL(url);
                objectUrls.delete(file);
            }
        }
    }

    function applyFiles(incoming: FileList | File[]): void {
        const list = Array.from(incoming);
        if (!list.length) return;

        const maxBytes = maxSizeMb * 1024 * 1024;
        const errors: string[] = [];
        const valid: File[] = [];

        for (const file of list) {
            if (!matchesAccept(file)) {
                errors.push(`Format "${file.name}" tidak didukung (${accept}).`);
                continue;
            }
            if (file.size > maxBytes) {
                errors.push(
                    `Ukuran "${file.name}" (${formatBytes(file.size)}) melebihi batas ${maxSizeMb} MB.`,
                );
                continue;
            }
            valid.push(file);
        }

        let nextFiles = multiple ? [...files, ...valid] : valid.slice(0, 1);
        if (multiple && nextFiles.length > maxFiles) {
            errors.push(`Maksimal ${maxFiles} file sekaligus.`);
            nextFiles = nextFiles.slice(0, maxFiles);
        }

        clientError = errors.length ? errors.join(' ') : null;

        if (valid.length > 0) {
            revokeUnusedUrls(nextFiles);
            files = nextFiles;
            onchange?.(nextFiles);
        }

        if (inputEl) {
            inputEl.value = '';
        }
    }

    function removeFile(target: File): void {
        const nextFiles = files.filter((f) => f !== target);
        revokeUnusedUrls(nextFiles);
        files = nextFiles;
        clientError = null;
        onchange?.(nextFiles);
    }

    function openFilePicker(): void {
        if (!isBusy) inputEl?.click();
    }

    function handleDrop(event: DragEvent): void {
        event.preventDefault();
        dragging = false;
        if (isBusy || !event.dataTransfer?.files?.length) return;
        applyFiles(event.dataTransfer.files);
    }

    function handleDragOver(event: DragEvent): void {
        event.preventDefault();
        if (!isBusy) dragging = true;
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (isBusy) return;
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openFilePicker();
        }
    }

    onDestroy(() => {
        for (const url of objectUrls.values()) {
            URL.revokeObjectURL(url);
        }
        objectUrls.clear();
    });
</script>

<div class="grid gap-1.5">
    {#if label}
        <span class="text-sm font-medium leading-none text-foreground">
            {label}
        </span>
    {/if}

    <input
        bind:this={inputEl}
        type="file"
        {accept}
        {multiple}
        disabled={isBusy}
        class="hidden"
        onchange={(e) => {
            const selected = (e.target as HTMLInputElement).files;
            if (selected) applyFiles(selected);
        }}
    />

    {#if !hasSingleFile}
        <div
            role="button"
            tabindex={isBusy ? -1 : 0}
            aria-disabled={isBusy}
            onclick={openFilePicker}
            onkeydown={handleKeydown}
            ondragover={handleDragOver}
            ondragleave={() => (dragging = false)}
            ondrop={handleDrop}
            class="flex cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed px-4 py-4 text-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {dragging
                ? 'border-primary bg-primary/5'
                : activeError
                  ? 'border-destructive bg-destructive/5'
                  : 'border-border bg-muted/20 hover:border-primary/60 hover:bg-muted/40'} {isBusy
                ? 'pointer-events-none opacity-70'
                : ''}"
        >
            {#if uploading}
                <LoaderCircle
                    class="size-6 animate-spin text-primary"
                    aria-hidden="true"
                />
                <p class="mt-2 text-xs font-medium text-foreground">
                    Mengupload file...
                </p>
            {:else}
                {#if hasOnlyImages}
                    <ImagePlus
                        class="size-6 text-muted-foreground"
                        aria-hidden="true"
                    />
                {:else}
                    <UploadCloud
                        class="size-6 text-muted-foreground"
                        aria-hidden="true"
                    />
                {/if}

                <p class="mt-2 text-xs font-medium text-foreground">
                    Klik atau seret {multiple ? 'file-file' : 'file'} ke sini
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {hint ?? `${accept ? `Format: ${accept} · ` : ''}Maks. ${maxSizeMb} MB${multiple ? ` · Maks. ${maxFiles} file` : ''}`}
                </p>
            {/if}
        </div>
    {/if}

    {#if items.length > 0}
        <ul
            class="grid gap-2 {hasSingleFile ? '' : 'mt-1'} {multiple ? 'sm:grid-cols-2' : 'grid-cols-1'}"
        >
            {#each items as item (item.id)}
                {#if item.isImage && item.previewUrl}
                    <li
                        ondragover={!multiple ? handleDragOver : undefined}
                        ondragleave={!multiple ? () => (dragging = false) : undefined}
                        ondrop={!multiple ? handleDrop : undefined}
                        class="relative overflow-hidden rounded-lg border p-2 transition-colors {dragging && !multiple
                            ? 'border-dashed border-primary bg-primary/5'
                            : 'border-border bg-card'}"
                    >
                        <div class="flex items-start gap-3">
                            <button
                                type="button"
                                onclick={() =>
                                    openPreview(
                                        item.previewUrl!,
                                        item.file.name,
                                        `Gambar · ${formatBytes(item.file.size)}`,
                                    )}
                                aria-label={`Perbesar preview ${item.file.name}`}
                                class="group relative w-20 shrink-0 cursor-zoom-in overflow-hidden rounded-md border bg-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {previewAspectClass}"
                            >
                                <img
                                    src={item.previewUrl}
                                    alt={item.file.name}
                                    class="h-full w-full object-contain"
                                />
                                {#if uploading}
                                    <span
                                        aria-hidden="true"
                                        class="absolute inset-0 flex items-center justify-center bg-slate-950/60 text-white"
                                    >
                                        <LoaderCircle class="size-4 animate-spin" />
                                    </span>
                                {:else}
                                    <span
                                        aria-hidden="true"
                                        class="absolute inset-0 flex items-center justify-center bg-slate-950/0 text-white opacity-0 transition-all group-hover:bg-slate-950/40 group-hover:opacity-100"
                                    >
                                        <ZoomIn class="size-4" />
                                    </span>
                                {/if}
                            </button>
                            <div class="min-w-0 flex-1 {!multiple ? '' : 'pr-6'}">
                                <p class="truncate text-xs font-semibold text-foreground">
                                    {item.file.name}
                                </p>
                                <p class="mt-0.5 text-[11px] text-muted-foreground">
                                    {#if uploading}
                                        Mengupload file...
                                    {:else}
                                        Gambar · {formatBytes(item.file.size)}
                                    {/if}
                                </p>
                            </div>
                            {#if !multiple}
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        onclick={openFilePicker}
                                        disabled={isBusy}
                                        class="inline-flex h-7 items-center gap-1 rounded-md border bg-background px-2 text-xs font-medium text-foreground transition-colors hover:border-primary hover:text-primary disabled:pointer-events-none disabled:opacity-60"
                                    >
                                        {#if uploading}
                                            <LoaderCircle class="size-3 animate-spin" aria-hidden="true" />
                                            Mengupload...
                                        {:else}
                                            <RefreshCw class="size-3" aria-hidden="true" />
                                            Ganti
                                        {/if}
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => removeFile(item.file)}
                                        disabled={isBusy}
                                        aria-label={`Hapus ${item.file.name}`}
                                        class="inline-flex size-7 items-center justify-center rounded-md border bg-background text-muted-foreground transition-colors hover:border-destructive hover:text-destructive disabled:pointer-events-none disabled:opacity-60"
                                    >
                                        <X class="size-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                            {/if}
                        </div>
                        {#if multiple}
                            <button
                                type="button"
                                onclick={() => removeFile(item.file)}
                                disabled={isBusy}
                                aria-label={`Hapus ${item.file.name}`}
                                class="absolute top-2 right-2 inline-flex size-6 items-center justify-center rounded-md border bg-background text-muted-foreground transition-colors hover:border-destructive hover:text-destructive disabled:pointer-events-none disabled:opacity-60"
                            >
                                <X class="size-3.5" aria-hidden="true" />
                            </button>
                        {/if}
                    </li>
                {:else}
                    {@const DocIcon = getNonImageIcon(item.file.name)}
                    <li
                        ondragover={!multiple ? handleDragOver : undefined}
                        ondragleave={!multiple ? () => (dragging = false) : undefined}
                        ondrop={!multiple ? handleDrop : undefined}
                        class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 transition-colors {dragging && !multiple
                            ? 'border-dashed border-primary bg-primary/5'
                            : 'border-border bg-card'}"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-foreground"
                            >
                                {#if uploading}
                                    <LoaderCircle class="size-4 animate-spin text-primary" aria-hidden="true" />
                                {:else}
                                    <DocIcon class="size-4" aria-hidden="true" />
                                {/if}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-foreground">
                                    {item.file.name}
                                </p>
                                <p class="text-[11px] text-muted-foreground">
                                    {#if uploading}
                                        Mengupload file...
                                    {:else}
                                        {formatBytes(item.file.size)}
                                    {/if}
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            {#if !multiple}
                                <button
                                    type="button"
                                    onclick={openFilePicker}
                                    disabled={isBusy}
                                    class="inline-flex h-7 items-center gap-1 rounded-md border bg-background px-2 text-xs font-medium text-foreground transition-colors hover:border-primary hover:text-primary disabled:pointer-events-none disabled:opacity-60"
                                >
                                    {#if uploading}
                                        <LoaderCircle class="size-3 animate-spin" aria-hidden="true" />
                                        Mengupload...
                                    {:else}
                                        <RefreshCw class="size-3" aria-hidden="true" />
                                        Ganti
                                    {/if}
                                </button>
                            {/if}
                            <button
                                type="button"
                                onclick={() => removeFile(item.file)}
                                disabled={isBusy}
                                aria-label={`Hapus ${item.file.name}`}
                                class="inline-flex shrink-0 items-center justify-center rounded-md border bg-background text-muted-foreground transition-colors hover:border-destructive hover:text-destructive disabled:pointer-events-none disabled:opacity-60 {!multiple ? 'size-7' : 'size-6'}"
                            >
                                <X class="size-3.5" aria-hidden="true" />
                            </button>
                        </div>
                    </li>
                {/if}
            {/each}
        </ul>
    {:else if existingUrl || existingName}
        <div
            role={!multiple ? 'region' : undefined}
            aria-label={!multiple ? 'Area ganti file' : undefined}
            ondragover={!multiple ? handleDragOver : undefined}
            ondragleave={!multiple ? () => (dragging = false) : undefined}
            ondrop={!multiple ? handleDrop : undefined}
            class="flex items-center justify-between gap-3 rounded-lg border p-2 transition-colors {hasSingleFile ? '' : 'mt-1'} {dragging && !multiple
                ? 'border-dashed border-primary bg-primary/5'
                : 'border-border bg-muted/20'}"
        >
            <div class="flex min-w-0 items-center gap-3">
                {#if isExistingImage(existingUrl, existingName)}
                    <button
                        type="button"
                        onclick={() =>
                            openPreview(
                                existingUrl!,
                                existingName ?? 'Preview saat ini',
                                'File tersimpan saat ini',
                            )}
                        aria-label={`Perbesar preview ${existingName ?? 'gambar saat ini'}`}
                        class="group relative w-16 shrink-0 cursor-zoom-in overflow-hidden rounded-md border bg-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {previewAspectClass}"
                    >
                        <img
                            src={existingUrl}
                            alt={existingName ?? 'Preview saat ini'}
                            class="h-full w-full object-contain"
                        />
                        {#if uploading}
                            <span
                                aria-hidden="true"
                                class="absolute inset-0 flex items-center justify-center bg-slate-950/60 text-white"
                            >
                                <LoaderCircle class="size-4 animate-spin" />
                            </span>
                        {:else}
                            <span
                                aria-hidden="true"
                                class="absolute inset-0 flex items-center justify-center bg-slate-950/0 text-white opacity-0 transition-all group-hover:bg-slate-950/40 group-hover:opacity-100"
                            >
                                <ZoomIn class="size-4" />
                            </span>
                        {/if}
                    </button>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-foreground">
                            {#if uploading}
                                Mengupload file baru...
                            {:else}
                                File tersimpan saat ini
                            {/if}
                        </p>
                        <p class="truncate text-[11px] text-muted-foreground">
                            {#if uploading}
                                Mohon tunggu sebentar.
                            {:else}
                                Klik gambar untuk memperbesar.
                            {/if}
                        </p>
                    </div>
                {:else}
                    {@const ExistingIcon = getNonImageIcon(existingName ?? existingUrl ?? '')}
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-foreground"
                    >
                        {#if uploading}
                            <LoaderCircle class="size-4 animate-spin text-primary" aria-hidden="true" />
                        {:else}
                            <ExistingIcon class="size-4" aria-hidden="true" />
                        {/if}
                    </span>
                    <p class="truncate text-xs text-muted-foreground">
                        {uploading ? 'Mengupload file baru...' : (existingName ?? existingUrl)}
                    </p>
                {/if}
            </div>
            {#if !multiple}
                <button
                    type="button"
                    onclick={openFilePicker}
                    disabled={isBusy}
                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border bg-background px-2 text-xs font-medium text-foreground transition-colors hover:border-primary hover:text-primary disabled:pointer-events-none disabled:opacity-60"
                >
                    {#if uploading}
                        <LoaderCircle class="size-3 animate-spin" aria-hidden="true" />
                        Mengupload...
                    {:else}
                        <RefreshCw class="size-3" aria-hidden="true" />
                        Ganti
                    {/if}
                </button>
            {/if}
        </div>
    {/if}

    {#if activeError}
        <p role="alert" class="text-xs font-medium text-destructive">
            {activeError}
        </p>
    {/if}

    {#if previewModal.open && previewModal.url}
        <div
            role="dialog"
            aria-modal="true"
            aria-label={previewModal.title}
            tabindex="-1"
            onclick={(e) => {
                if (e.target === e.currentTarget) closePreview();
            }}
            onkeydown={(e) => {
                if (e.key === 'Escape') closePreview();
            }}
            onwheel={handleLightboxWheel}
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-xs"
        >
            <div
                class="fixed top-4 right-4 z-10 flex items-center gap-1 rounded-full bg-black/60 p-1 text-white backdrop-blur-sm"
            >
                <button
                    type="button"
                    onclick={zoomOut}
                    disabled={previewModal.zoom <= MIN_ZOOM}
                    aria-label="Perkecil gambar"
                    class="inline-flex size-8 items-center justify-center rounded-full transition-colors hover:bg-white/15 disabled:opacity-40"
                >
                    <ZoomOut class="size-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    onclick={resetZoom}
                    aria-label="Reset zoom ke 100%"
                    class="min-w-12 rounded-full px-2 py-1 text-xs font-medium tabular-nums transition-colors hover:bg-white/15"
                >
                    {Math.round(previewModal.zoom * 100)}%
                </button>
                <button
                    type="button"
                    onclick={zoomIn}
                    disabled={previewModal.zoom >= MAX_ZOOM}
                    aria-label="Perbesar gambar"
                    class="inline-flex size-8 items-center justify-center rounded-full transition-colors hover:bg-white/15 disabled:opacity-40"
                >
                    <ZoomIn class="size-4" aria-hidden="true" />
                </button>
                <span aria-hidden="true" class="mx-0.5 h-4 w-px bg-white/20"></span>
                <button
                    type="button"
                    onclick={closePreview}
                    aria-label="Tutup preview"
                    class="inline-flex size-8 items-center justify-center rounded-full transition-colors hover:bg-white/15"
                >
                    <X class="size-4" aria-hidden="true" />
                </button>
            </div>

            <div
                class="flex max-h-full max-w-full items-center justify-center overflow-auto"
                onclick={(e) => {
                    if (e.target === e.currentTarget) closePreview();
                }}
                onkeydown={(e) => {
                    if (e.key === 'Escape') closePreview();
                }}
                role="presentation"
            >
                <img
                    src={previewModal.url}
                    alt={previewModal.title}
                    ondblclick={() => {
                        previewModal.zoom = previewModal.zoom > 1 ? 1 : 2;
                    }}
                    style={`transform: scale(${previewModal.zoom});`}
                    class="max-h-[88vh] max-w-[92vw] origin-center cursor-zoom-in rounded object-contain transition-transform duration-150 select-none {previewModal.zoom > 1 ? 'cursor-zoom-out' : ''}"
                />
            </div>

            {#if previewModal.title}
                <p
                    class="pointer-events-none fixed bottom-4 left-1/2 max-w-[90vw] -translate-x-1/2 truncate rounded-full bg-black/50 px-3 py-1 text-xs text-white/85 backdrop-blur-sm"
                >
                    {previewModal.title}{previewModal.subtitle ? ` · ${previewModal.subtitle}` : ''}
                </p>
            {/if}
        </div>
    {/if}
</div>

<svelte:window onkeydown={handleLightboxKeydown} />
