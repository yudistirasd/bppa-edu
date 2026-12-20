<script lang="ts">
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';

    let {
        open = $bindable(false),
        title = 'Yakin ingin menghapus?',
        description = 'Tindakan ini tidak dapat dibatalkan.',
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
    <DialogContent class="sm:max-w-md">
        <div class="flex flex-col items-center gap-3 pt-2 text-center">
            <div class="flex size-14 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                <AlertTriangle class="size-7" />
            </div>
            <DialogTitle class="text-lg font-bold">{title}</DialogTitle>
            <DialogDescription class="text-sm text-muted-foreground">
                {description}
            </DialogDescription>
        </div>
        <DialogFooter class="mt-4 flex-row justify-center gap-2 sm:justify-center">
            <Button
                type="button"
                variant="outline"
                onclick={() => (open = false)}
                disabled={loading}
            >
                {cancelLabel}
            </Button>
            <Button
                type="button"
                variant="destructive"
                onclick={onConfirm}
                disabled={loading}
            >
                {loading ? 'Memproses...' : confirmLabel}
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
