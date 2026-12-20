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
    import FolderOpen from '@lucide/svelte/icons/folder-open';
    import HardDrive from '@lucide/svelte/icons/hard-drive';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';

    interface UsageCategory {
        key: string;
        label: string;
        file_count: number;
        bytes: number;
    }

    interface UsageFileEntry {
        path: string;
        size_bytes: number;
        last_modified: number | null;
        category: string;
    }

    interface DiskUsagePayload {
        disk: string;
        driver: string;
        used_bytes: number;
        max_bytes: number;
        remaining_bytes: number;
        percentage: number;
        file_count: number;
        categories: UsageCategory[];
        largest_files: UsageFileEntry[];
        checked_at: string;
        error: string | null;
    }

    let {
        usage,
    }: {
        usage: DiskUsagePayload;
    } = $props();

    let refreshing = $state(false);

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
</script>

<AppHead title="Disk Usage - Settings" />

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <Heading
            variant="small"
            title="Disk Usage (Cloudflare R2)"
            description="Pantau pemakaian penyimpanan media website dengan batas kuota maksimal 5 GB."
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
            <div class="flex items-baseline justify-between gap-2 text-sm">
                <span class="font-semibold text-foreground tabular-nums">
                    {formatBytes(usage.used_bytes)}
                    <span class="font-normal text-muted-foreground">
                        dari {formatBytes(usage.max_bytes)}
                    </span>
                </span>
                <span class="font-bold text-foreground tabular-nums">
                    {usage.percentage}%
                </span>
            </div>

            <div
                class="mt-2 h-3 w-full overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-valuenow={usage.percentage}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-label="Persentase penggunaan penyimpanan R2"
            >
                <div
                    class="h-full rounded-full transition-all duration-500 {barColorClass}"
                    style={`width: ${Math.max(usage.used_bytes > 0 ? 1.5 : 0, usage.percentage)}%`}
                ></div>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-border pt-4 sm:grid-cols-4">
            <div>
                <dt class="text-xs text-muted-foreground">Terpakai</dt>
                <dd class="mt-0.5 text-sm font-bold text-foreground tabular-nums">
                    {formatBytes(usage.used_bytes)}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Sisa Kuota</dt>
                <dd class="mt-0.5 text-sm font-bold text-foreground tabular-nums">
                    {formatBytes(usage.remaining_bytes)}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Batas Maksimal</dt>
                <dd class="mt-0.5 text-sm font-bold text-foreground tabular-nums">
                    5.00 GB
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Total File</dt>
                <dd class="mt-0.5 text-sm font-bold text-foreground tabular-nums">
                    {usage.file_count} file
                </dd>
            </div>
        </dl>
    </div>

    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-foreground">
            Rincian per Kategori Folder
        </h3>

        <div class="grid gap-3 sm:grid-cols-2">
            {#each usage.categories as cat (cat.key)}
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border border-border bg-card p-3.5"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <FolderOpen
                            class="size-4 shrink-0 text-muted-foreground"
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
                </div>
            {/each}
        </div>
    </div>

    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-foreground">
            10 File Terbesar
        </h3>

        {#if usage.largest_files.length === 0}
            <div
                class="rounded-lg border border-dashed border-border bg-muted/30 p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada file media tersimpan di bucket {usage.disk}.
            </div>
        {:else}
            <div class="overflow-x-auto rounded-lg border border-border bg-card">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted/50 text-muted-foreground">
                        <tr>
                            <th class="px-3.5 py-2.5 font-semibold">Path File</th>
                            <th class="px-3.5 py-2.5 font-semibold">Kategori</th>
                            <th class="px-3.5 py-2.5 font-semibold">Diubah</th>
                            <th class="px-3.5 py-2.5 text-right font-semibold">Ukuran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        {#each usage.largest_files as file (file.path)}
                            <tr class="hover:bg-muted/30">
                                <td class="max-w-xs truncate px-3.5 py-2.5 font-mono text-[11px] text-foreground" title={file.path}>
                                    {file.path}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-muted-foreground">
                                    {file.category}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-muted-foreground">
                                    {formatDate(file.last_modified)}
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2.5 text-right font-semibold text-foreground tabular-nums">
                                    {formatBytes(file.size_bytes)}
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {/if}
    </div>
</div>
