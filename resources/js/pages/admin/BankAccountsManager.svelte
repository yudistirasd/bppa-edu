<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Rekening Pembayaran', href: '/admin/bank-accounts' },
        ],
    };
</script>

<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';

    interface BankAccountRow {
        id: string;
        bank_name: string;
        account_number: string;
        account_holder: string;
        instructions: string | null;
        is_active: boolean;
        sort_order: number;
    }

    let { accounts = [] }: { accounts?: BankAccountRow[] } = $props();

    const createForm = useForm({
        bank_name: '',
        account_number: '',
        account_holder: '',
        instructions: '',
        is_active: true,
        sort_order: 0,
    });

    function submitCreate(e: SubmitEvent) {
        e.preventDefault();
        createForm.post('/admin/bank-accounts', {
            onSuccess: () => createForm.reset(),
        });
    }

    function toggleActive(account: BankAccountRow) {
        router.put(`/admin/bank-accounts/${account.id}`, {
            ...account,
            is_active: !account.is_active,
        });
    }

    function remove(account: BankAccountRow) {
        if (!confirm(`Hapus rekening ${account.bank_name} ${account.account_number}?`)) {
            return;
        }
        router.delete(`/admin/bank-accounts/${account.id}`);
    }
</script>

<AppHead title="Rekening Pembayaran" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Pengaturan Rekening Pembayaran
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Rekening aktif akan ditampilkan pada instruksi pembayaran peserta setelah berkas disetujui.
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-12">
        <form
            onsubmit={submitCreate}
            class="space-y-4 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 lg:col-span-5"
        >
            <h2 class="text-base font-bold text-(--bbp-navy)">Tambah Rekening</h2>
            <div class="grid gap-1.5">
                <Label for="bank_name">Nama Bank</Label>
                <Input id="bank_name" bind:value={createForm.bank_name} required placeholder="BCA / Mandiri / BSI" class="bg-(--bbp-bg)" />
                <InputError message={createForm.errors.bank_name} />
            </div>
            <div class="grid gap-1.5">
                <Label for="account_number">Nomor Rekening</Label>
                <Input id="account_number" bind:value={createForm.account_number} required class="bg-(--bbp-bg) font-mono" />
                <InputError message={createForm.errors.account_number} />
            </div>
            <div class="grid gap-1.5">
                <Label for="account_holder">Atas Nama</Label>
                <Input id="account_holder" bind:value={createForm.account_holder} required class="bg-(--bbp-bg)" />
                <InputError message={createForm.errors.account_holder} />
            </div>
            <div class="grid gap-1.5">
                <Label for="instructions">Catatan Transfer (Opsional)</Label>
                <textarea
                    id="instructions"
                    rows="2"
                    bind:value={createForm.instructions}
                    placeholder="Cantumkan ID peserta pada berita transfer"
                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-sm"
                ></textarea>
            </div>
            <label class="flex items-center gap-2 text-xs font-medium">
                <input type="checkbox" bind:checked={createForm.is_active} />
                Aktifkan rekening ini
            </label>
            <Button
                type="submit"
                disabled={createForm.processing}
                class="w-full bg-[#0B3D91] text-white hover:bg-[#082E70]"
            >
                {#if createForm.processing}<Spinner />{/if}
                Simpan Rekening
            </Button>
        </form>

        <section class="space-y-3 lg:col-span-7">
            {#each accounts as account (account.id)}
                <div class="flex flex-col gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-0.5">
                        <p class="text-sm font-bold text-(--bbp-navy)">{account.bank_name}</p>
                        <p class="font-mono text-base font-bold text-(--bbp-text)">{account.account_number}</p>
                        <p class="text-xs text-(--bbp-muted)">a.n. {account.account_holder}</p>
                        {#if account.instructions}
                            <p class="text-xs text-(--bbp-muted)">{account.instructions}</p>
                        {/if}
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            onclick={() => toggleActive(account)}
                            class="rounded-full px-3 py-1 text-xs font-semibold {account.is_active
                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'}"
                        >
                            {account.is_active ? 'Aktif' : 'Nonaktif'}
                        </button>
                        <button
                            type="button"
                            onclick={() => remove(account)}
                            aria-label="Hapus rekening"
                            class="inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) text-rose-600 hover:bg-rose-50"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            {:else}
                <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-10 text-center text-sm text-(--bbp-muted)">
                    Belum ada rekening pembayaran. Tambahkan minimal satu rekening aktif.
                </div>
            {/each}
        </section>
    </div>
</div>
