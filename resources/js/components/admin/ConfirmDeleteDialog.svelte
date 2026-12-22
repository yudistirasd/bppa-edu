<script lang="ts">
    import LoaderCircle from '@lucide/svelte/icons/loader-circle';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogTitle,
    } from '@/components/ui/dialog';

    let {
        open = $bindable(false),
        title = 'Yakin ingin menghapus?',
        description = 'Data ini akan dihapus.',
        confirmLabel = 'Ya, Hapus',
        cancelLabel = 'Batal',
        loading = false,
        onConfirm,
    }: {
        open?: boolean;
        title?: string;
        description?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        loading?: boolean;
        onConfirm: () => void;
    } = $props();
</script>

<Dialog bind:open>
    <DialogContent
        class="rounded-2xl border border-border bg-card p-7 text-center shadow-xl sm:max-w-sm"
    >
        <div class="flex flex-col items-center">
            <div
                class="mb-5 flex size-20 items-center justify-center rounded-full border-4 border-amber-400/90 bg-amber-50 text-4xl font-semibold text-amber-500 dark:border-amber-500/80 dark:bg-amber-950/40 dark:text-amber-400"
                aria-hidden="true"
            >
                !
            </div>

            <DialogTitle class="text-xl font-bold tracking-tight text-foreground">
                {title}
            </DialogTitle>

            <DialogDescription class="mt-2 text-sm leading-relaxed text-muted-foreground">
                {description}
            </DialogDescription>

            <div class="mt-6 flex w-full items-center justify-center gap-3">
                <button
                    type="button"
                    onclick={onConfirm}
                    disabled={loading}
                    class="inline-flex min-h-10 min-w-28 cursor-pointer items-center justify-center gap-2 rounded-lg bg-red-600 px-5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {#if loading}
                        <LoaderCircle class="size-4 animate-spin" aria-hidden="true" />
                        Menghapus...
                    {:else}
                        {confirmLabel}
                    {/if}
                </button>
                <button
                    type="button"
                    onclick={() => (open = false)}
                    disabled={loading}
                    class="inline-flex min-h-10 min-w-24 cursor-pointer items-center justify-center rounded-lg bg-slate-200 px-5 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600"
                >
                    {cancelLabel}
                </button>
            </div>
        </div>
    </DialogContent>
</Dialog>
