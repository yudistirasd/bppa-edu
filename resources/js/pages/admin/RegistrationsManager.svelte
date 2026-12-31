<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pendaftaran Peserta', href: '/admin/registrations' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { Link, router } from '@inertiajs/svelte';
    import Copy from '@lucide/svelte/icons/copy';
    import Download from '@lucide/svelte/icons/download';
    import Printer from '@lucide/svelte/icons/printer';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import {
        downloadParticipantPhotosBulk,
        formatDateTime,
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface RegistrationItem {
        id: string;
        registration_number: string;
        participant_id: string | null;
        participant_code: string | null;
        participant_name: string;
        participant_email: string;
        photo_url: string | null;
        wave_id: string;
        wave_name: string;
        class_name: string;
        purchase_type: string;
        meeting_count: number | null;
        total_amount: number;
        status: string;
        created_at: string | null;
    }

    let {
        registrations = [],
        counts,
        waves = [],
        filters,
        dummyAccount = null,
    }: {
        registrations?: RegistrationItem[];
        counts: Record<string, number>;
        waves?: Array<{ wave_id: string; wave_name: string }>;
        filters: { status: string; wave: string; search: string };
        dummyAccount?: {
            name: string;
            email: string;
            password: string;
            participant_code: string;
        } | null;
    } = $props();

    let search = $state(untrack(() => filters.search));
    let generatingDummy = $state(false);
    let confirmOpen = $state(false);
    let deleting = $state(false);
    let pendingDelete = $state<RegistrationItem | null>(null);
    let selectedRegIds = $state<string[]>([]);

    const MAX_BULK_PHOTOS = 50;
    const regsWithPhotos = $derived(
        registrations.filter((r) => Boolean(r.photo_url && r.participant_id)),
    );
    const allPhotosSelected = $derived(
        regsWithPhotos.length > 0 &&
            regsWithPhotos.slice(0, MAX_BULK_PHOTOS).every((r) => selectedRegIds.includes(r.id)),
    );

    function toggleRegSelection(id: string): void {
        if (selectedRegIds.includes(id)) {
            selectedRegIds = selectedRegIds.filter((item) => item !== id);
        } else {
            if (selectedRegIds.length >= MAX_BULK_PHOTOS) {
                toast.warning(`Maksimal ${MAX_BULK_PHOTOS} baris dapat dipilih sekaligus.`);
                return;
            }
            selectedRegIds = [...selectedRegIds, id];
        }
    }

    function toggleAllPhotos(): void {
        if (allPhotosSelected) {
            selectedRegIds = [];
        } else {
            if (regsWithPhotos.length > MAX_BULK_PHOTOS) {
                toast.info(`Memilih ${MAX_BULK_PHOTOS} pendaftaran pertama (batas maksimal per unduhan).`);
            }
            selectedRegIds = regsWithPhotos.slice(0, MAX_BULK_PHOTOS).map((r) => r.id);
        }
    }

    function handleBulkPhotoDownload(): void {
        const source =
            selectedRegIds.length > 0
                ? regsWithPhotos.filter((r) => selectedRegIds.includes(r.id))
                : regsWithPhotos;
        const uniqueParticipantIds = Array.from(
            new Set(
                source
                    .map((r) => r.participant_id)
                    .filter((id): id is string => Boolean(id)),
            ),
        );

        if (uniqueParticipantIds.length > MAX_BULK_PHOTOS) {
            toast.info(`Mengunduh ${MAX_BULK_PHOTOS} foto peserta pertama (batas maksimal per unduhan).`);
        }

        downloadParticipantPhotosBulk(uniqueParticipantIds.slice(0, MAX_BULK_PHOTOS));
    }

    function generateDummy() {
        generatingDummy = true;
        router.post(
            '/admin/dummy-participants',
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    generatingDummy = false;
                },
            },
        );
    }

    async function copyText(label: string, value: string) {
        try {
            await navigator.clipboard.writeText(value);
            toast.success(`${label} disalin`);
        } catch {
            toast.error(`Gagal menyalin ${label}`);
        }
    }

    function requestDelete(reg: RegistrationItem) {
        pendingDelete = reg;
        confirmOpen = true;
    }

    function confirmDelete() {
        if (!pendingDelete) return;
        deleting = true;
        router.delete(`/admin/registrations/${pendingDelete.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                confirmOpen = false;
                pendingDelete = null;
            },
            onFinish: () => {
                deleting = false;
            },
        });
    }

    const tabs = $derived([
        { key: 'all', label: 'Semua', count: counts.all ?? 0 },
        { key: 'pending_review', label: 'Review Berkas', count: counts.pending_review ?? 0 },
        { key: 'needs_revision', label: 'Koreksi', count: counts.needs_revision ?? 0 },
        { key: 'awaiting_payment', label: 'Menunggu Bayar', count: counts.awaiting_payment ?? 0 },
        { key: 'payment_verification', label: 'Verifikasi Bayar', count: counts.payment_verification ?? 0 },
        { key: 'paid', label: 'Lunas', count: counts.paid ?? 0 },
    ]);

    function applyFilters(next: { status?: string; wave?: string; search?: string }) {
        router.get(
            '/admin/registrations',
            {
                status: next.status ?? filters.status,
                wave: next.wave ?? filters.wave,
                search: next.search ?? search,
            },
            { preserveState: true, replace: true },
        );
    }

    function submitSearch(e: SubmitEvent) {
        e.preventDefault();
        applyFilters({ search });
    }
</script>

<AppHead title="Pendaftaran Peserta" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
                Pendaftaran Peserta
            </h1>
            <p class="text-sm text-(--bbp-muted)">
                Review berkas tata tertib &amp; surat pernyataan serta verifikasi bukti transfer peserta.
            </p>
        </div>
        <Button
            type="button"
            variant="outline"
            loading={generatingDummy}
            loadingText="Membuat akun..."
            onclick={generateDummy}
        >
            <UserPlus class="size-4" aria-hidden="true" />
            Generate Akun Dummy
        </Button>
    </div>

    {#if dummyAccount}
        <div class="flex flex-col gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-950 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
            <div class="space-y-1">
                <p class="font-bold">Akun Dummy Peserta Siap Dipakai ({dummyAccount.participant_code})</p>
                <p class="font-mono text-xs">
                    Email: <strong>{dummyAccount.email}</strong> · Password: <strong>{dummyAccount.password}</strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onclick={() => copyText('Email', dummyAccount.email)}
                >
                    <Copy class="size-3.5" aria-hidden="true" /> Salin Email
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onclick={() => copyText('Password', dummyAccount.password)}
                >
                    <Copy class="size-3.5" aria-hidden="true" /> Salin Password
                </Button>
            </div>
        </div>
    {/if}

    <div class="flex flex-wrap gap-2">
        {#each tabs as tab (tab.key)}
            <button
                type="button"
                onclick={() => applyFilters({ status: tab.key })}
                class="inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-xs font-semibold transition-colors {filters.status === tab.key
                    ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                    : 'border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) hover:border-(--bbp-blue)'}"
            >
                {tab.label}
                <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px]">
                    {tab.count}
                </span>
            </button>
        {/each}
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <form onsubmit={submitSearch} class="relative flex-1 max-w-md">
            <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-(--bbp-muted)" aria-hidden="true" />
            <Input
                bind:value={search}
                placeholder="Cari ID peserta, nama, email, atau no registrasi..."
                class="bg-(--bbp-surface) pl-9"
            />
        </form>

        <select
            value={filters.wave}
            onchange={(e) => applyFilters({ wave: (e.currentTarget as HTMLSelectElement).value })}
            class="h-10 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 text-sm text-(--bbp-text)"
        >
            <option value="all">Semua Gelombang</option>
            {#each waves as wave (wave.wave_id)}
                <option value={wave.wave_id}>{wave.wave_name}</option>
            {/each}
        </select>

        {#if regsWithPhotos.length > 0}
            <Button
                type="button"
                variant="outline"
                class="h-10 shrink-0 gap-1.5 border-(--bbp-border) bg-(--bbp-surface) text-xs font-semibold text-(--bbp-navy) hover:border-(--bbp-blue)"
                onclick={handleBulkPhotoDownload}
            >
                <Download class="size-3.5" aria-hidden="true" />
                {#if selectedRegIds.length > 0}
                    Unduh Foto ({selectedRegIds.length} terpilih)
                {:else}
                    Unduh Foto (Maks. {Math.min(regsWithPhotos.length, MAX_BULK_PHOTOS)})
                {/if}
            </Button>
        {/if}
    </div>

    {#if registrations.length === 0}
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-10 text-center text-sm text-(--bbp-muted)">
            Tidak ada pendaftaran sesuai filter saat ini.
        </div>
    {:else}
        <div class="overflow-x-auto rounded-xl border border-(--bbp-border) bg-(--bbp-surface)">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-(--bbp-border) bg-(--bbp-bg) text-xs font-semibold text-(--bbp-muted)">
                    <tr>
                        <th class="w-10 px-3 py-3 text-center">
                            <input
                                type="checkbox"
                                checked={allPhotosSelected}
                                disabled={regsWithPhotos.length === 0}
                                onchange={toggleAllPhotos}
                                aria-label="Pilih semua pendaftaran yang memiliki foto"
                                class="size-4 rounded border-(--bbp-border) accent-[#0B3D91]"
                            />
                        </th>
                        <th class="px-4 py-3">Peserta</th>
                        <th class="px-4 py-3">Gelombang / Kelas</th>
                        <th class="px-4 py-3">Skema</th>
                        <th class="px-4 py-3">Nominal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-(--bbp-border)/70">
                    {#each registrations as reg (reg.id)}
                        {@const meta = getStatusMeta(registrationStatusMeta, reg.status)}
                        <tr class="hover:bg-(--bbp-bg)/60">
                            <td class="px-3 py-3 text-center">
                                {#if reg.photo_url}
                                    <input
                                        type="checkbox"
                                        checked={selectedRegIds.includes(reg.id)}
                                        onchange={() => toggleRegSelection(reg.id)}
                                        aria-label={`Pilih foto ${reg.participant_name}`}
                                        class="size-4 rounded border-(--bbp-border) accent-[#0B3D91]"
                                    />
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    {#if reg.photo_url}
                                        <img
                                            src={reg.photo_url}
                                            alt={`Foto ${reg.participant_name}`}
                                            class="size-10 shrink-0 rounded-md border border-(--bbp-border) object-cover"
                                        />
                                    {:else}
                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-bg) text-xs font-bold text-(--bbp-muted)">
                                            {reg.participant_name.slice(0, 2).toUpperCase()}
                                        </div>
                                    {/if}
                                    <div class="min-w-0">
                                        <p class="font-semibold text-(--bbp-text)">{reg.participant_name}</p>
                                        <p class="font-mono text-xs text-(--bbp-muted)">
                                            ID: {reg.participant_code ?? '-'} · {reg.registration_number}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-(--bbp-text)">{reg.class_name}</p>
                                <p class="text-xs text-(--bbp-muted)">{reg.wave_name} · {formatDateTime(reg.created_at)}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-(--bbp-text)">
                                {reg.purchase_type === 'package'
                                    ? 'Paket 1 Kelas'
                                    : `${reg.meeting_count ?? 1} Pertemuan`}
                            </td>
                            <td class="px-4 py-3 font-semibold text-(--bbp-navy)">
                                {formatRupiah(reg.total_amount)}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {meta.className}">
                                    {meta.label}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    {#if reg.photo_url}
                                        <a
                                            href={`${reg.photo_url}?download=1`}
                                            aria-label={`Unduh foto ${reg.participant_name}`}
                                            title={`Unduh foto ${reg.participant_name}`}
                                            class="inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-blue) hover:border-(--bbp-blue) hover:bg-(--bbp-blue)/10"
                                        >
                                            <Download class="size-4" aria-hidden="true" />
                                        </a>
                                    {/if}
                                    {#if reg.status === 'paid'}
                                        <a
                                            href={`/admin/registrations/${reg.id}/receipt`}
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-700 bg-white px-2.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-200 dark:hover:bg-emerald-900/60"
                                        >
                                            <Printer class="size-3.5" aria-hidden="true" />
                                            Kwitansi
                                        </a>
                                    {/if}
                                    <Link
                                        href={`/admin/registrations/${reg.id}`}
                                        class="inline-flex h-8 items-center rounded-md bg-[#0B3D91] px-3 text-xs font-semibold text-white hover:bg-[#082E70]"
                                    >
                                        Detail
                                    </Link>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Hapus ${reg.registration_number}`}
                                        onclick={() => requestDelete(reg)}
                                    >
                                        <Trash2 class="size-4 text-destructive" aria-hidden="true" />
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

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title="Hapus Pendaftaran"
    description={pendingDelete
        ? `Pendaftaran ${pendingDelete.registration_number} (${pendingDelete.participant_name}) akan dihapus dan kuota kelas otomatis dikembalikan.`
        : 'Pendaftaran ini akan dihapus.'}
    loading={deleting}
    onConfirm={confirmDelete}
/>
