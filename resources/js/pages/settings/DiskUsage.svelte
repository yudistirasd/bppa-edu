<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Settings', href: '/settings/profile' },
            { title: 'Disk Usage', href: '/settings/disk-usage' },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Download from '@lucide/svelte/icons/download';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Eye from '@lucide/svelte/icons/eye';
    import FileText from '@lucide/svelte/icons/file-text';
    import FolderOpen from '@lucide/svelte/icons/folder-open';
    import HardDrive from '@lucide/svelte/icons/hard-drive';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { showErrorToast } from '@/lib/flash-toast';

    interface UsageCategory {
        key: string;
        label: string;
        file_count: number;
        bytes: number;
    }

    interface UsageFileEntry {
        path: string;
        url?: string | null;
        display_name?: string | null;
        download_url?: string | null;
        size_bytes: number;
        last_modified: number | null;
        category: string;
        category_key?: string;
        in_use: boolean;
        used_by: string | null;
        can_delete: boolean;
    }

    interface DiskUsagePayload {
        disk: string;
        driver: string;
        used_bytes: number;
        max_bytes: number;
        remaining_bytes: number;
        percentage: number;
        file_count: number;
        in_use_count: number;
        orphan_count: number;
        categories: UsageCategory[];
        largest_files: UsageFileEntry[];
        files: UsageFileEntry[];
        checked_at: string;
        error: string | null;
    }

    type FileFilter = 'all' | 'orphan' | 'in_use';

    let {
        usage,
    }: {
        usage: DiskUsagePayload;
    } = $props();

    let refreshing = $state(false);
    let fileFilter = $state<FileFilter>('all');
    let selectedCategory = $state<string | null>(null);
    let confirmOpen = $state(false);
    let deleting = $state(false);
    let targetFile = $state<UsageFileEntry | null>(null);
    let previewOpen = $state(false);
    let previewFile = $state<UsageFileEntry | null>(null);

    function isImageFile(path: string): boolean {
        return /\.(jpe?g|png|webp|gif|svg)$/i.test(path);
    }

    function isPdfFile(path: string): boolean {
        return /\.pdf$/i.test(path);
    }

    function openPreview(file: UsageFileEntry): void {
        previewFile = file;
        previewOpen = true;
    }

    const allFiles = $derived(usage.files ?? usage.largest_files ?? []);

    function getFileCategoryKey(file: UsageFileEntry): string {
        if (file.category_key) return file.category_key;
        const firstSegment = (file.path.split('/')[0] ?? '').toLowerCase();
        const known = usage.categories.find((c) => c.key === firstSegment);
        return known ? known.key : 'lainnya';
    }

    const activeCategoryLabel = $derived(
        selectedCategory
            ? (usage.categories.find((c) => c.key === selectedCategory)?.label ?? selectedCategory)
            : null,
    );

    const categoryScopedFiles = $derived(
        selectedCategory
            ? allFiles.filter((file) => getFileCategoryKey(file) === selectedCategory)
            : allFiles,
    );

    const filteredFiles = $derived(
        fileFilter === 'orphan'
            ? categoryScopedFiles.filter((file) => !file.in_use)
            : fileFilter === 'in_use'
              ? categoryScopedFiles.filter((file) => file.in_use)
              : categoryScopedFiles,
    );

    const scopedOrphanCount = $derived(
        categoryScopedFiles.filter((file) => !file.in_use).length,
    );
    const scopedInUseCount = $derived(
        categoryScopedFiles.filter((file) => file.in_use).length,
    );

    function toggleCategory(key: string): void {
        selectedCategory = selectedCategory === key ? null : key;
    }

    function formatBytes(bytes: number): string {
        if (!bytes || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        const exponent = Math.min(
            units.length - 1,
            Math.floor(Math.log(bytes) / Math.log(1024)),
        );
        const value = bytes / 1024 ** exponent;
        return `${value.toFixed(exponent === 0 ? 0 : 2)} ${units[exponent]}`;
    }

    function formatDate(timestamp: number | null): string {
        if (!timestamp) return '-';
        return new Date(timestamp * 1000).toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    const barColorClass = $derived(
        usage.percentage >= 90
            ? 'bg-red-600'
            : usage.percentage >= 75
              ? 'bg-amber-500'
              : 'bg-[#0B3D91]',
    );

    const statusBadgeClass = $derived(
        usage.error
            ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
            : usage.percentage >= 90
              ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
              : usage.percentage >= 75
                ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-300'
                : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    );

    const statusLabel = $derived(
        usage.error
            ? 'Gangguan Koneksi'
            : usage.percentage >= 90
              ? 'Hampir Penuh'
              : usage.percentage >= 75
                ? 'Perlu Dipantau'
                : 'Aman',
    );

    function handleRefresh(): void {
        refreshing = true;
        router.post(
            '/settings/disk-usage/refresh',
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    refreshing = false;
                },
            },
        );
    }

    function requestDeleteFile(file: UsageFileEntry): void {
        if (file.in_use) return;
        targetFile = file;
        confirmOpen = true;
    }

    function confirmDeleteFile(): void {
        if (!targetFile) return;
        deleting = true;
        router.delete('/settings/disk-usage/file', {
            data: { path: targetFile.path },
            preserveScroll: true,
            onSuccess: () => {
                confirmOpen = false;
                targetFile = null;
            },
            onError: (errors) => showErrorToast(errors, 'Gagal menghapus file media.'),
            onFinish: () => {
                deleting = false;
            },
        });
    }
</script>

<AppHead title="Disk Usage - Settings" />

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <Heading
            variant="small"
            title="Disk Usage"
            description="Pantau pemakaian penyimpanan media website. File Media hanya bisa dihapus jika data utamanya sudah dihapus."
        />

        <Button
            type="button"
            variant="outline"
            onclick={handleRefresh}
            disabled={refreshing}
            class="shrink-0"
        >
            <RefreshCw
                class="size-4 {refreshing ? 'animate-spin' : ''}"
                aria-hidden="true"
            />
            {refreshing ? 'Memperbarui...' : 'Perbarui Data'}
        </Button>
    </div>

    {#if usage.error}
        <div
            role="alert"
            class="flex items-start gap-3 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/50 dark:text-red-200"
        >
            <AlertTriangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <div class="space-y-1">
                <p class="font-semibold">Gagal membaca bucket penyimpanan</p>
                <p class="text-xs leading-relaxed opacity-90">{usage.error}</p>
            </div>
        </div>
    {/if}

    <div class="rounded-xl border border-border bg-card p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span
                    class="flex size-9 items-center justify-center rounded-lg bg-muted text-foreground"
                >
                    <HardDrive class="size-4" aria-hidden="true" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-foreground">
                        Penyimpanan Aktif: <code class="rounded bg-muted px-1.5 py-0.5 text-xs">{usage.disk}</code>
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Driver: {usage.driver.toUpperCase()} · Terakhir diperiksa {new Date(usage.checked_at).toLocaleString('id-ID')}
                    </p>
                </div>
            </div>

            <span class="rounded-md px-2.5 py-1 text-xs font-semibold {statusBadgeClass}">
                {statusLabel}
            </span>
        </div>

        <div class="mt-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                <span class="font-semibold text-foreground tabular-nums">
                    {formatBytes(usage.used_bytes)}
                    <span class="font-normal text-muted-foreground">
                        dari {formatBytes(usage.max_bytes)}
                    </span>
                </span>
                <div class="flex items-center gap-3 tabular-nums">
                    <span class="rounded-md bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        Total File: <strong class="text-foreground">{usage.file_count}</strong> file
                    </span>
                    <span class="font-bold text-foreground">
                        {usage.percentage}%
                    </span>
                </div>
            </div>

            <div
                class="mt-2 h-3 w-full overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-valuenow={usage.percentage}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-label="Persentase penggunaan penyimpanan"
            >
                <div
                    class="h-full rounded-full transition-all duration-500 {barColorClass}"
                    style={`width: ${Math.max(usage.used_bytes > 0 ? 1.5 : 0, usage.percentage)}%`}
                ></div>
            </div>
        </div>
    </div>

    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-semibold text-foreground">
                Rincian per Kategori Folder
            </h3>
            <span class="text-xs text-muted-foreground">
                Klik kategori untuk memfilter daftar file
            </span>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {#each usage.categories as cat (cat.key)}
                {@const isSelected = selectedCategory === cat.key}
                <button
                    type="button"
                    onclick={() => toggleCategory(cat.key)}
                    aria-pressed={isSelected}
                    class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-lg border p-3.5 text-left transition-colors {isSelected
                        ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                        : 'border-border bg-card hover:border-primary/40 hover:bg-muted/40'}"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <FolderOpen
                            class="size-4 shrink-0 {isSelected ? 'text-primary' : 'text-muted-foreground'}"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-foreground">
                                {cat.label}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                /{cat.key} · {cat.file_count} file
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 text-xs font-semibold text-foreground tabular-nums">
                        {formatBytes(cat.bytes)}
                    </span>
                </button>
            {/each}
        </div>
    </div>

    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-semibold text-foreground">
                    Daftar File Media
                </h3>
                {#if activeCategoryLabel}
                    <button
                        type="button"
                        onclick={() => (selectedCategory = null)}
                        class="inline-flex cursor-pointer items-center gap-1 rounded-md bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary hover:bg-primary/20"
                    >
                        {activeCategoryLabel}
                        <X class="size-3" aria-hidden="true" />
                    </button>
                {/if}
            </div>

            <div class="flex flex-wrap gap-1.5">
                <Button
                    type="button"
                    size="sm"
                    variant={fileFilter === 'all' ? 'default' : 'outline'}
                    onclick={() => (fileFilter = 'all')}
                >
                    Semua ({categoryScopedFiles.length})
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={fileFilter === 'orphan' ? 'default' : 'outline'}
                    onclick={() => (fileFilter = 'orphan')}
                >
                    Aman Dihapus ({scopedOrphanCount})
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={fileFilter === 'in_use' ? 'default' : 'outline'}
                    onclick={() => (fileFilter = 'in_use')}
                >
                    Digunakan ({scopedInUseCount})
                </Button>
            </div>
        </div>

        {#if filteredFiles.length === 0}
            <div
                class="rounded-lg border border-dashed border-border bg-muted/30 p-6 text-center text-sm text-muted-foreground"
            >
                {allFiles.length === 0
                    ? `Belum ada file media tersimpan di bucket ${usage.disk}.`
                    : 'Tidak ada file media pada filter ini.'}
            </div>
        {:else}
            <div class="overflow-x-auto rounded-lg border border-border bg-card">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted/50 text-muted-foreground">
                        <tr>
                            <th class="px-3.5 py-2.5 font-semibold">Path File</th>
                            <th class="px-3.5 py-2.5 font-semibold">Kategori</th>
                            <th class="px-3.5 py-2.5 font-semibold">Status</th>
                            <th class="px-3.5 py-2.5 font-semibold">Diubah</th>
                            <th class="px-3.5 py-2.5 text-right font-semibold">Ukuran</th>
                            <th class="px-3.5 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        {#each filteredFiles as file (file.path)}
                            <tr class="hover:bg-muted/30">
                                <td class="max-w-xs px-3.5 py-2.5 text-foreground" title={file.path}>
                                    {#if file.display_name}
                                        <p class="truncate text-xs font-medium text-foreground">
                                            {file.display_name}
                                        </p>
                                        <p class="truncate font-mono text-[10px] text-muted-foreground">
                                            {file.path}
                                        </p>
                                    {:else}
                                        <span class="block truncate font-mono text-[11px]">
                                            {file.path}
                                        </span>
                                    {/if}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-muted-foreground">
                                    {file.category}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5">
                                    {#if file.in_use}
                                        <span class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-300">
                                            Digunakan · {file.used_by}
                                        </span>
                                    {:else}
                                        <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                            Aman Dihapus
                                        </span>
                                    {/if}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-muted-foreground">
                                    {formatDate(file.last_modified)}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-right font-semibold text-foreground tabular-nums">
                                    {formatBytes(file.size_bytes)}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Lihat ${file.path}`}
                                            title="Lihat pratinjau file"
                                            onclick={() => openPreview(file)}
                                        >
                                            <Eye class="size-4" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            disabled={file.in_use}
                                            aria-label={file.in_use
                                                ? `${file.path} masih digunakan oleh ${file.used_by}`
                                                : `Hapus ${file.path}`}
                                            title={file.in_use
                                                ? `Tidak bisa dihapus: masih digunakan oleh ${file.used_by}. Hapus data utamanya terlebih dahulu.`
                                                : 'Hapus file media dari penyimpanan'}
                                            onclick={() => requestDeleteFile(file)}
                                        >
                                            <Trash2
                                                class="size-4 {file.in_use
                                                    ? 'text-muted-foreground/50'
                                                    : 'text-destructive'}"
                                            />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {/if}
    </div>
</div>

<Dialog bind:open={previewOpen}>
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
        {#if previewFile}
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        {previewFile.category}
                    </span>
                    {#if previewFile.in_use}
                        <span class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-300">
                            Digunakan · {previewFile.used_by}
                        </span>
                    {:else}
                        <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                            Aman Dihapus
                        </span>
                    {/if}
                </div>
                <DialogTitle class="break-all text-sm font-bold {previewFile.display_name ? '' : 'font-mono'}">
                    {previewFile.display_name ?? previewFile.path}
                </DialogTitle>
                <DialogDescription class="text-xs text-muted-foreground">
                    {#if previewFile.display_name}
                        <span class="block truncate font-mono text-[11px]">{previewFile.path}</span>
                    {/if}
                    Ukuran: {formatBytes(previewFile.size_bytes)} · Diubah: {formatDate(previewFile.last_modified)}
                </DialogDescription>
            </div>

            <div class="mt-2 overflow-hidden rounded-lg border border-border bg-muted/30">
                {#if !previewFile.url}
                    <div class="flex flex-col items-center justify-center gap-2 p-10 text-center text-sm text-muted-foreground">
                        <FileText class="size-10 opacity-60" aria-hidden="true" />
                        <p>URL file tidak tersedia untuk pratinjau. Klik "Perbarui Data" untuk memuat ulang.</p>
                    </div>
                {:else if isImageFile(previewFile.path)}
                    <div class="flex items-center justify-center bg-slate-950/5 p-3 dark:bg-slate-950/40">
                        <img
                            src={previewFile.url}
                            alt={previewFile.path}
                            class="max-h-[60vh] w-auto max-w-full rounded object-contain"
                        />
                    </div>
                {:else if isPdfFile(previewFile.path)}
                    <iframe
                        src={previewFile.url}
                        title={previewFile.path}
                        class="h-[65vh] w-full bg-white"
                    ></iframe>
                {:else}
                    <div class="flex flex-col items-center justify-center gap-2 p-10 text-center text-sm text-muted-foreground">
                        <FileText class="size-10 opacity-60" aria-hidden="true" />
                        <p>Format file ini tidak dapat dipratinjau langsung di browser.</p>
                    </div>
                {/if}
            </div>

            <DialogFooter class="mt-2 gap-2 sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    {#if previewFile.download_url}
                        <Button variant="outline" asChild>
                            {#snippet children(props)}
                                <a
                                    {...props}
                                    href={previewFile?.download_url}
                                >
                                    <Download class="mr-1.5 size-4" /> Unduh (Nama Asli)
                                </a>
                            {/snippet}
                        </Button>
                    {/if}
                    {#if previewFile.url}
                        <Button variant="outline" asChild>
                            {#snippet children(props)}
                                <a
                                    {...props}
                                    href={previewFile?.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink class="mr-1.5 size-4" /> Buka di Tab Baru
                                </a>
                            {/snippet}
                        </Button>
                    {/if}
                </div>
                <Button type="button" onclick={() => (previewOpen = false)}>Tutup</Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title="Hapus File Media Ini?"
    description={targetFile
        ? `File "${targetFile.path}" (${formatBytes(targetFile.size_bytes)}) akan dihapus permanen dari penyimpanan.`
        : 'File media akan dihapus permanen dari penyimpanan.'}
    confirmLabel="Ya, Hapus Permanen"
    loading={deleting}
    onConfirm={confirmDeleteFile}
/>
