<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pendaftaran', href: '/peserta/pendaftaran' },
            { title: 'Detail', href: '#' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { Link, router, useForm } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Landmark from '@lucide/svelte/icons/landmark';
    import Printer from '@lucide/svelte/icons/printer';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import AppHead from '@/components/AppHead.svelte';
    import FileActionRow from '@/components/FileActionRow.svelte';
    import FilePreviewDialog from '@/components/FilePreviewDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import {
        documentStatusMeta,
        formatDateTime,
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface BankAccountOption {
        id: string;
        bank_name: string;
        account_number: string;
        account_holder: string;
        instructions: string | null;
    }

    interface DocInfo {
        name: string | null;
        status: string;
        note: string | null;
        url: string | null;
    }

    interface RegistrationDetailData {
        id: string;
        registration_number: string;
        wave_name: string;
        status: string;
        purchase_type: string;
        meeting_count: number | null;
        subtotal_amount: number;
        registration_fee_amount: number;
        exam_fee_amount: number;
        discount_amount: number;
        merchandise_items: Array<{ name: string; price: number; qty: number; image?: string | null; subtotal: number }>;
        merchandise_amount: number;
        total_amount: number;
        course_class: { id: string; name: string; category: string; total_meetings?: number } | null;
        items: Array<{ id: string; meeting_label: string; title: string; unit_price: number }>;
        tata_tertib: DocInfo;
        surat_pernyataan: DocInfo;
        admin_note: string | null;
        payment: {
            bank_account_id: string | null;
            bank_account: { bank_name: string; account_number: string; account_holder: string } | null;
            proof_name: string | null;
            proof_url: string | null;
            sender_name: string | null;
            bank_name: string | null;
            transferred_at: string | null;
            submitted_at: string | null;
            verified_at: string | null;
            note: string | null;
        };
    }

    let {
        registration,
        bankAccounts = [],
    }: {
        registration: RegistrationDetailData;
        bankAccounts?: BankAccountOption[];
    } = $props();

    const statusMeta = $derived(getStatusMeta(registrationStatusMeta, registration.status));

    const reviseForm = useForm<{
        tata_tertib_file: File | null;
        surat_pernyataan_file: File | null;
    }>({
        tata_tertib_file: null,
        surat_pernyataan_file: null,
    });

    const paymentForm = useForm<{
        bank_account_id: string;
        payment_sender_name: string;
        payment_bank_name: string;
        payment_transferred_at: string;
        payment_proof_file: File | null;
    }>(
        untrack(() => ({
            bank_account_id: registration.payment.bank_account_id ?? bankAccounts[0]?.id ?? '',
            payment_sender_name: registration.payment.sender_name ?? '',
            payment_bank_name: registration.payment.bank_name ?? '',
            payment_transferred_at:
                registration.payment.transferred_at ?? new Date().toISOString().slice(0, 10),
            payment_proof_file: null,
        })),
    );

    let previewOpen = $state(false);
    let previewDoc = $state<{ title: string; fileName: string | null; url: string | null }>({
        title: 'Pratinjau Berkas',
        fileName: null,
        url: null,
    });

    function openPreview(title: string, fileName: string | null, url: string | null) {
        if (!url) return;
        previewDoc = { title, fileName, url };
        previewOpen = true;
    }

    function submitRevision(e: SubmitEvent) {
        e.preventDefault();
        reviseForm.post(`/peserta/pendaftaran/${registration.id}/resubmit`, {
            forceFormData: true,
        });
    }

    function submitPayment(e: SubmitEvent) {
        e.preventDefault();
        paymentForm.post(`/peserta/pendaftaran/${registration.id}/payment`, {
            forceFormData: true,
        });
    }

    let refreshingStatus = $state(false);

    function refreshStatus(): void {
        if (refreshingStatus) return;
        refreshingStatus = true;
        console.info('[RegistrationPolling] Refresh status manual dari detail pendaftaran...');
        router.reload({
            only: ['registration'],
            onSuccess: () => {
                toast.success('Status pendaftaran diperbarui');
            },
            onFinish: () => {
                refreshingStatus = false;
            },
        });
    }
</script>

<AppHead title={`Pendaftaran ${registration.registration_number}`} />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-(--bbp-muted)">
                {registration.registration_number} · {registration.wave_name}
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
                {registration.course_class?.name ?? 'Detail Pendaftaran'}
            </h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                onclick={refreshStatus}
                disabled={refreshingStatus}
                class="h-8 gap-1.5 text-xs"
            >
                <RefreshCw class="size-3.5 {refreshingStatus ? 'animate-spin' : ''}" aria-hidden="true" />
                {refreshingStatus ? 'Memeriksa...' : 'Refresh Status'}
            </Button>
            <span class="w-fit rounded-full px-3 py-1 text-xs font-semibold {statusMeta.className}">
                {statusMeta.label}
            </span>
        </div>
    </div>

    {#if registration.status === 'paid'}
        <div class="flex flex-col gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-950 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
            <div class="flex items-start gap-2.5">
                <CheckCircle2 class="mt-0.5 size-5 shrink-0 text-emerald-600" aria-hidden="true" />
                <div>
                    <p class="text-sm font-bold">Pembayaran Lunas — Akses Kelas Terbuka</p>
                    <p class="text-xs opacity-90">
                        Diverifikasi pada {formatDateTime(registration.payment.verified_at)}.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href={`/peserta/pendaftaran/${registration.id}/kwitansi`}
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 w-fit items-center gap-1.5 rounded-md border border-emerald-700 bg-white px-4 text-sm font-semibold text-emerald-800 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-200 dark:hover:bg-emerald-900/60"
                >
                    <Printer class="size-4" aria-hidden="true" />
                    Cetak Kwitansi
                </a>
                {#if registration.course_class}
                    <Link
                        href={`/peserta/kelas/${registration.course_class.id}`}
                        class="inline-flex h-9 w-fit items-center rounded-md bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800"
                    >
                        Buka Kelas
                    </Link>
                {/if}
            </div>
        </div>
    {/if}

    <div class="grid gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">Berkas Pendaftaran</h2>

                {#if registration.admin_note}
                    <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                        <strong>Catatan Admin:</strong> {registration.admin_note}
                    </div>
                {/if}

                <div class="space-y-3">
                    {#each [
                        { key: 'tata_tertib_file', label: 'Tata Tertib', doc: registration.tata_tertib },
                        { key: 'surat_pernyataan_file', label: 'Surat Pernyataan Orang Tua', doc: registration.surat_pernyataan },
                    ] as item (item.key)}
                        {@const docMeta = getStatusMeta(documentStatusMeta, item.doc.status)}
                        <div class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-(--bbp-text)">{item.label}</p>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {docMeta.className}">
                                    {docMeta.label}
                                </span>
                            </div>
                            {#if item.doc.url}
                                <FileActionRow
                                    variant="surface"
                                    fileName={item.doc.name ?? 'Berkas'}
                                    downloadUrl={item.doc.url}
                                    onpreview={() => openPreview(item.label, item.doc.name, item.doc.url)}
                                />
                            {/if}
                            {#if item.doc.note}
                                <p class="rounded bg-rose-50 px-2.5 py-1.5 text-xs text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                                    Catatan koreksi: {item.doc.note}
                                </p>
                            {/if}
                        </div>
                    {/each}
                </div>

                {#if registration.status === 'needs_revision'}
                    <form onsubmit={submitRevision} class="space-y-3 border-t border-(--bbp-border) pt-4">
                        <p class="text-xs font-semibold text-(--bbp-navy)">
                            Upload Ulang Berkas Koreksi
                        </p>
                        {#if registration.tata_tertib.status === 'needs_revision'}
                            <div class="grid gap-1">
                                <Label for="revise_tata">Tata Tertib Baru</Label>
                                <input
                                    id="revise_tata"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    onchange={(e) => {
                                        reviseForm.tata_tertib_file = (e.currentTarget as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs"
                                />
                                <InputError message={reviseForm.errors.tata_tertib_file} />
                            </div>
                        {/if}
                        {#if registration.surat_pernyataan.status === 'needs_revision'}
                            <div class="grid gap-1">
                                <Label for="revise_surat">Surat Pernyataan Orang Tua Baru</Label>
                                <input
                                    id="revise_surat"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    onchange={(e) => {
                                        reviseForm.surat_pernyataan_file = (e.currentTarget as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs"
                                />
                                <InputError message={reviseForm.errors.surat_pernyataan_file} />
                            </div>
                        {/if}
                        <Button
                            type="submit"
                            loading={reviseForm.processing}
                            loadingText="Mengirim ulang..."
                            class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                        >
                            Kirim Ulang Berkas
                        </Button>
                    </form>
                {/if}
            </section>

            {#if registration.status === 'awaiting_payment'}
                <section class="rounded-xl border border-sky-300 bg-sky-50/70 p-5 space-y-4 dark:border-sky-800 dark:bg-sky-950/30">
                    <div class="flex items-center gap-2">
                        <Landmark class="size-5 text-(--bbp-navy)" aria-hidden="true" />
                        <h2 class="text-base font-bold text-(--bbp-navy)">
                            Instruksi Pembayaran &amp; Konfirmasi Transfer
                        </h2>
                    </div>

                    {#if registration.payment.note}
                        <div class="rounded-md border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                            <strong>Bukti sebelumnya ditolak:</strong> {registration.payment.note}
                        </div>
                    {/if}

                    <div class="grid gap-3 sm:grid-cols-2">
                        {#each bankAccounts as account (account.id)}
                            <div class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-3.5 text-xs space-y-1">
                                <p class="font-bold text-(--bbp-navy)">{account.bank_name}</p>
                                <p class="font-mono text-sm font-bold text-(--bbp-text)">{account.account_number}</p>
                                <p class="text-(--bbp-muted)">a.n. {account.account_holder}</p>
                                {#if account.instructions}
                                    <p class="pt-1 text-(--bbp-muted)">{account.instructions}</p>
                                {/if}
                            </div>
                        {:else}
                            <p class="text-xs text-(--bbp-muted)">
                                Rekening pembayaran belum diatur oleh admin.
                            </p>
                        {/each}
                    </div>

                    <form onsubmit={submitPayment} class="space-y-3 border-t border-(--bbp-border) pt-4">
                        <div class="grid gap-1.5">
                            <Label for="bank_account_id">Rekening Tujuan Transfer</Label>
                            <select
                                id="bank_account_id"
                                bind:value={paymentForm.bank_account_id}
                                required
                                class="h-10 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm"
                            >
                                {#each bankAccounts as account (account.id)}
                                    <option value={account.id}>
                                        {account.bank_name} — {account.account_number} (a.n. {account.account_holder})
                                    </option>
                                {/each}
                            </select>
                            <InputError message={paymentForm.errors.bank_account_id} />
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <Label for="payment_sender_name">Nama Pengirim</Label>
                                <Input
                                    id="payment_sender_name"
                                    bind:value={paymentForm.payment_sender_name}
                                    required
                                    class="bg-(--bbp-bg)"
                                />
                                <InputError message={paymentForm.errors.payment_sender_name} />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="payment_bank_name">Bank Pengirim</Label>
                                <Input
                                    id="payment_bank_name"
                                    bind:value={paymentForm.payment_bank_name}
                                    required
                                    placeholder="BCA / Mandiri / BSI / dll"
                                    class="bg-(--bbp-bg)"
                                />
                                <InputError message={paymentForm.errors.payment_bank_name} />
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <Label for="payment_transferred_at">Tanggal Transfer</Label>
                                <Input
                                    id="payment_transferred_at"
                                    type="date"
                                    bind:value={paymentForm.payment_transferred_at}
                                    required
                                    class="bg-(--bbp-bg)"
                                />
                                <InputError message={paymentForm.errors.payment_transferred_at} />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="payment_proof_file">Bukti Transfer (PDF/JPG/PNG)</Label>
                                <input
                                    id="payment_proof_file"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    onchange={(e) => {
                                        paymentForm.payment_proof_file = (e.currentTarget as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs"
                                />
                                <InputError message={paymentForm.errors.payment_proof_file} />
                            </div>
                        </div>
                        <Button
                            type="submit"
                            loading={paymentForm.processing}
                            loadingText="Mengirim bukti..."
                            disabled={bankAccounts.length === 0}
                            class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                        >
                            Kirim Bukti Transfer
                        </Button>
                    </form>
                </section>
            {:else if registration.payment.proof_url}
                <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-2 text-sm">
                    <h2 class="text-base font-bold text-(--bbp-navy)">Informasi Pembayaran</h2>
                    <p class="text-xs text-(--bbp-muted)">
                        Pengirim: {registration.payment.sender_name ?? '-'} ({registration.payment.bank_name ?? '-'}) ·
                        Tanggal: {registration.payment.transferred_at ?? '-'}
                    </p>
                    <FileActionRow
                        fileName={registration.payment.proof_name ?? 'Bukti Transfer'}
                        downloadUrl={registration.payment.proof_url}
                        onpreview={() =>
                            openPreview(
                                'Bukti Transfer',
                                registration.payment.proof_name,
                                registration.payment.proof_url,
                            )}
                    />
                </section>
            {/if}
        </div>

        <aside class="lg:col-span-5">
            <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">Rincian Investasi</h2>
                <div class="space-y-2 border-b border-(--bbp-border) pb-3 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Kelas</span>
                        <span class="text-right font-semibold text-(--bbp-text)">
                            {registration.course_class?.name ?? '-'}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Skema</span>
                        <span class="font-medium text-(--bbp-text)">
                            {registration.purchase_type === 'package'
                                ? 'Paket 1 Kelas Penuh'
                                : `Fleksibel (${registration.meeting_count ?? 1}x)`}
                        </span>
                    </div>
                </div>

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">
                            {registration.purchase_type === 'package' && registration.course_class?.total_meetings
                                ? `Materi (${registration.course_class.total_meetings}x pertemuan)`
                                : `Materi (${registration.meeting_count ?? 1}x pertemuan)`}
                        </span>
                        <span class="font-medium text-(--bbp-text) tabular-nums">
                            {formatRupiah(registration.subtotal_amount)}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Pendaftaran</span>
                        <span class="font-medium text-(--bbp-text) tabular-nums">
                            {formatRupiah(registration.registration_fee_amount)}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Ujian &amp; sertifikat</span>
                        <span class="font-medium text-(--bbp-text) tabular-nums">
                            {formatRupiah(registration.exam_fee_amount)}
                        </span>
                    </div>
                    {#if registration.discount_amount > 0}
                        <div class="flex justify-between gap-2 text-emerald-700 dark:text-emerald-400">
                            <span>Diskon Paket</span>
                            <span class="font-semibold tabular-nums">
                                -{formatRupiah(registration.discount_amount)}
                            </span>
                        </div>
                    {/if}
                    {#if registration.merchandise_amount > 0 && registration.merchandise_items.length > 0}
                        <div class="border-t border-(--bbp-border)/70 pt-2 space-y-1">
                            <div class="flex justify-between gap-2">
                                <span class="font-medium text-(--bbp-navy)">Merchandise</span>
                                <span class="font-medium text-(--bbp-text) tabular-nums">
                                    {formatRupiah(registration.merchandise_amount)}
                                </span>
                            </div>
                            {#each registration.merchandise_items as item, idx (`${item.name}-${idx}`)}
                                <div class="flex justify-between gap-2 text-xs text-(--bbp-muted)">
                                    <span>{item.name} × {item.qty}</span>
                                    <span class="tabular-nums">{formatRupiah(item.subtotal)}</span>
                                </div>
                            {/each}
                        </div>
                    {/if}
                    <div class="border-t border-(--bbp-border) pt-3 flex items-baseline justify-between gap-2">
                        <span class="font-bold text-(--bbp-navy)">Total Investasi</span>
                        <span class="text-xl font-extrabold text-[#0B3D91] tabular-nums dark:text-sky-300">
                            {formatRupiah(registration.total_amount)}
                        </span>
                    </div>
                </div>

                {#if registration.items.length > 0}
                    <div class="border-t border-(--bbp-border) pt-3 space-y-1.5">
                        <p class="text-xs font-semibold text-(--bbp-navy)">
                            Pertemuan yang Dibeli (Berurutan):
                        </p>
                        <ul class="space-y-1 text-xs">
                            {#each registration.items as item (item.id)}
                                <li class="rounded bg-(--bbp-bg) px-2.5 py-1.5">
                                    <span class="font-semibold">{item.meeting_label}</span> — {item.title}
                                </li>
                            {/each}
                        </ul>
                    </div>
                {/if}
            </div>
        </aside>
    </div>
</div>

<FilePreviewDialog
    bind:open={previewOpen}
    title={previewDoc.title}
    fileName={previewDoc.fileName}
    url={previewDoc.url}
/>
