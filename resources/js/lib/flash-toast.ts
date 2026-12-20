import { router } from '@inertiajs/svelte';
import { toast } from 'svelte-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    if (typeof window === 'undefined') {
        return;
    }

    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
}

export function showErrorToast(
    errors: Record<string, string>,
    fallback = 'Gagal menyimpan perubahan. Periksa kembali isian Anda.',
): void {
    const firstError = Object.values(errors)[0];
    toast.error(firstError || fallback);
}
