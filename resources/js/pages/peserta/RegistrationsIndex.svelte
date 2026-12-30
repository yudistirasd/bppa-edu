<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pendaftaran', href: '/peserta/pendaftaran' },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Plus from '@lucide/svelte/icons/plus';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import {
        formatDateTime,
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface RegistrationRow {
        id: string;
        registration_number: string;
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
    }: {
        registrations?: RegistrationRow[];
    } = $props();

    let refreshing = $state(false);

    function refreshStatus(): void {
        if (refreshing) return;
        refreshing = true;
        console.info('[RegistrationPolling] Refresh status manual dari daftar pendaftaran...');
        router.reload({
            only: ['registrations'],
            onSuccess: () => {
                toast.success('Status pendaftaran diperbarui');
            },
            onFinish: () => {
                refreshing = false;
            },
        });
    }
</script>

<AppHead title="Pendaftaran Saya" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-col gap-3 rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
                Riwayat Pendaftaran
            </span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight">
                Pendaftaran Saya
            </h1>
            <p class="mt-1 text-sm text-slate-200">
                Pantau status review berkas, instruksi pembayaran, dan aktivasi kelas Anda.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                onclick={refreshStatus}
                disabled={refreshing}
                class="inline-flex h-10 items-center gap-1.5 rounded-md border border-white/30 bg-white/10 px-3.5 text-sm font-medium text-white transition-colors hover:bg-white/20 disabled:opacity-60"
            >
                <RefreshCw class="size-4 {refreshing ? 'animate-spin' : ''}" aria-hidden="true" />
                {refreshing ? 'Memeriksa...' : 'Refresh Status'}
            </button>
            <Link
                href="/peserta/pendaftaran/baru"
                class="inline-flex h-10 w-fit items-center gap-1.5 rounded-md bg-amber-400 px-4 text-sm font-bold text-slate-950 hover:bg-amber-300"
            >
                <Plus class="size-4" aria-hidden="true" />
                Daftar Kelas Baru
            </Link>
        </div>
    </div>

    {#if registrations.length === 0}
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-10 text-center">
            <p class="text-sm font-medium text-(--bbp-text)">
                Belum ada pendaftaran kelas.
            </p>
            <p class="mt-1 text-xs text-(--bbp-muted)">
                Mulai daftar kelas dengan memilih gelombang, paket kelas, dan mengunggah berkas bertanda tangan wali murid.
            </p>
            <Link
                href="/peserta/pendaftaran/baru"
                class="mt-4 inline-flex h-9 items-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white hover:bg-[#082E70]"
            >
                Mulai Pendaftaran
            </Link>
        </div>
    {:else}
        <div class="overflow-hidden rounded-xl border border-(--bbp-border) bg-(--bbp-bg)">
            <div class="divide-y divide-(--bbp-border)/70">
                {#each registrations as reg (reg.id)}
                    {@const meta = getStatusMeta(registrationStatusMeta, reg.status)}
                    <Link
                        href={`/peserta/pendaftaran/${reg.id}`}
                        class="flex flex-col gap-3 p-4 transition-colors hover:bg-(--bbp-surface) sm:flex-row sm:items-center sm:justify-between sm:p-5"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-(--bbp-muted)">
                                    {reg.registration_number}
                                </span>
                                <span class="rounded-full bg-(--bbp-surface) px-2 py-0.5 text-[11px] font-medium text-(--bbp-navy)">
                                    {reg.wave_name}
                                </span>
                            </div>
                            <p class="text-base font-bold text-(--bbp-text)">
                                {reg.class_name}
                            </p>
                            <p class="text-xs text-(--bbp-muted)">
                                {reg.purchase_type === 'package'
                                    ? 'Paket 1 Kelas Penuh'
                                    : `${reg.meeting_count ?? 1} Pertemuan Berurutan`}
                                · {formatDateTime(reg.created_at)}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 sm:flex-col sm:items-end sm:gap-1.5">
                            <span class="text-sm font-bold text-(--bbp-navy)">
                                {formatRupiah(reg.total_amount)}
                            </span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {meta.className}">
                                {meta.label}
                            </span>
                        </div>
                    </Link>
                {/each}
            </div>
        </div>
    {/if}
</div>
