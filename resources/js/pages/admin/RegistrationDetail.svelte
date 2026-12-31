<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pendaftaran Peserta', href: '/admin/registrations' },
            { title: 'Detail', href: '#' },
        ],
    };
</script>

<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import Printer from '@lucide/svelte/icons/printer';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import FileActionRow from '@/components/FileActionRow.svelte';
    import FilePreviewDialog from '@/components/FilePreviewDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import {
        documentStatusMeta,
        formatDateTime,
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface RegistrationDetailData {
        id: string;
        registration_number: string;
        wave_name: string;
        status: string;
        purchase_type: string;
        meeting_count: number | null;
        subtotal_amount: number;
        registration_fee_amount: number;
        merchandise_items: Array<{ name: string; price: number; qty: number; image?: string | null; subtotal: number }>;
        merchandise_amount: number;
        total_amount: number;
        admin_note: string | null;
        reviewed_by: string | null;
        reviewed_at: string | null;
        course_class: { id: string; name: string; category: string } | null;
        participant: {
            participant_code: string | null;
            name: string | null;
            email: string | null;
            full_name: string | null;
            father_name: string | null;
            mother_name: string | null;
            parent_phone: string | null;
            participant_phone: string | null;
            address: string | null;
            photo_url: string | null;
        };
        items: Array<{ id: string; meeting_label: string; title: string; unit_price: number }>;
        tata_tertib: { name: string | null; status: string; note: string | null; url: string | null };
        surat_pernyataan: { name: string | null; status: string; note: string | null; url: string | null };
        payment: {
            bank_account: { bank_name: string; account_number: string; account_holder: string } | null;
            proof_name: string | null;
            proof_url: string | null;
            sender_name: string | null;
            bank_name: string | null;
            transferred_at: string | null;
            submitted_at: string | null;
            verified_by: string | null;
            verified_at: string | null;
            note: string | null;
        };
    }

    let { registration }: { registration: RegistrationDetailData } = $props();

    const statusMeta = $derived(getStatusMeta(registrationStatusMeta, registration.status));

    const approveForm = useForm({ admin_note: '' });
    const revisionForm = useForm({
        revise_tata_tertib: false,
        tata_tertib_note: '',
        revise_surat_pernyataan: false,
        surat_pernyataan_note: '',
        admin_note: '',
    });
    const verifyPaymentForm = useForm({ payment_note: '' });
    const rejectPaymentForm = useForm({ payment_note: '' });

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

    function approveDocuments(e: SubmitEvent) {
        e.preventDefault();
        approveForm.post(`/admin/registrations/${registration.id}/approve-documents`);
    }

    function requestRevision(e: SubmitEvent) {
        e.preventDefault();
        revisionForm.post(`/admin/registrations/${registration.id}/request-revision`);
    }

    function verifyPayment(e: SubmitEvent) {
        e.preventDefault();
        verifyPaymentForm.post(`/admin/registrations/${registration.id}/verify-payment`);
    }

    let confirmDeleteOpen = $state(false);
    let deleting = $state(false);

    function confirmDeleteRegistration() {
        deleting = true;
        router.delete(`/admin/registrations/${registration.id}`, {
            onFinish: () => {
                deleting = false;
                confirmDeleteOpen = false;
            },
        });
    }

    function rejectPayment(e: SubmitEvent) {
        e.preventDefault();
        rejectPaymentForm.post(`/admin/registrations/${registration.id}/reject-payment`);
    }
</script>

<AppHead title={`Review ${registration.registration_number}`} />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-(--bbp-muted)">
                {registration.registration_number} · {registration.wave_name} · ID Peserta: {registration.participant.participant_code ?? '-'}
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
                {registration.participant.full_name ?? registration.participant.name}
            </h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="w-fit rounded-full px-3 py-1 text-xs font-semibold {statusMeta.className}">
                {statusMeta.label}
            </span>
            {#if registration.status === 'paid'}
                <a
                    href={`/admin/registrations/${registration.id}/receipt`}
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-700 bg-white px-3 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-200 dark:hover:bg-emerald-900/60"
                >
                    <Printer class="size-3.5" aria-hidden="true" />
                    Cetak Kwitansi
                </a>
            {/if}
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300"
                onclick={() => (confirmDeleteOpen = true)}
            >
                <Trash2 class="size-3.5" aria-hidden="true" />
                Hapus
            </Button>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-(--bbp-navy)">Biodata Peserta</h2>
                    {#if registration.participant.photo_url}
                        <a
                            href={`${registration.participant.photo_url}?download=1`}
                            class="inline-flex h-8 items-center gap-1.5 rounded-md bg-[#0B3D91] px-2.5 text-xs font-semibold text-white hover:bg-[#082E70]"
                        >
                            <Download class="size-3.5" aria-hidden="true" />
                            Unduh Foto
                        </a>
                    {/if}
                </div>
                {#if registration.participant.photo_url}
                    <div class="flex items-center gap-4 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-3">
                        <img
                            src={registration.participant.photo_url}
                            alt={`Foto ${registration.participant.full_name ?? registration.participant.name ?? 'Peserta'}`}
                            class="aspect-3/4 w-20 shrink-0 rounded-md border border-(--bbp-border) object-cover"
                        />
                        <div class="text-xs text-(--bbp-muted)">
                            <p class="font-semibold text-(--bbp-text)">Foto Kartu Akses Peserta</p>
                            <p class="mt-0.5">Digunakan untuk pembuatan kartu akses dan kwitansi peserta.</p>
                        </div>
                    </div>
                {/if}
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-(--bbp-muted)">Email</dt>
                        <dd class="font-medium">{registration.participant.email ?? '-'}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-(--bbp-muted)">No. HP Peserta</dt>
                        <dd class="font-medium">{registration.participant.participant_phone ?? '-'}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-(--bbp-muted)">Nama Ayah</dt>
                        <dd class="font-medium">{registration.participant.father_name ?? '-'}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-(--bbp-muted)">Nama Ibu</dt>
                        <dd class="font-medium">{registration.participant.mother_name ?? '-'}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-(--bbp-muted)">No. HP Orang Tua</dt>
                        <dd class="font-medium">{registration.participant.parent_phone ?? '-'}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-(--bbp-muted)">Alamat</dt>
                        <dd class="font-medium">{registration.participant.address ?? '-'}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">Review Berkas Pendaftaran</h2>

                <div class="grid gap-3 sm:grid-cols-2">
                    {#each [
                        { label: 'Tata Tertib', doc: registration.tata_tertib },
                        { label: 'Surat Pernyataan Orang Tua', doc: registration.surat_pernyataan },
                    ] as entry (entry.label)}
                        {@const docMeta = getStatusMeta(documentStatusMeta, entry.doc.status)}
                        <div class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold">{entry.label}</span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {docMeta.className}">
                                    {docMeta.label}
                                </span>
                            </div>
                            {#if entry.doc.url}
                                <FileActionRow
                                    variant="surface"
                                    fileName={entry.doc.name ?? 'Berkas'}
                                    downloadUrl={entry.doc.url}
                                    onpreview={() => openPreview(entry.label, entry.doc.name, entry.doc.url)}
                                />
                            {/if}
                            {#if entry.doc.note}
                                <p class="text-xs text-rose-700 dark:text-rose-300">{entry.doc.note}</p>
                            {/if}
                        </div>
                    {/each}
                </div>

                {#if registration.status === 'pending_review' || registration.status === 'needs_revision'}
                    <div class="grid gap-4 border-t border-(--bbp-border) pt-4 md:grid-cols-2">
                        <form onsubmit={approveDocuments} class="space-y-3 rounded-lg border border-emerald-300 bg-emerald-50/60 p-4 dark:border-emerald-800 dark:bg-emerald-950/30">
                            <h3 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                                Setujui Kedua Berkas
                            </h3>
                            <div class="grid gap-1">
                                <Label for="approve_note">Catatan (Opsional)</Label>
                                <textarea
                                    id="approve_note"
                                    rows="2"
                                    bind:value={approveForm.admin_note}
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs"
                                ></textarea>
                            </div>
                            <Button
                                type="submit"
                                loading={approveForm.processing}
                                loadingText="Menyetujui..."
                                class="w-full bg-emerald-700 text-white hover:bg-emerald-800"
                            >
                                Approve Berkas
                            </Button>
                        </form>

                        <form onsubmit={requestRevision} class="space-y-3 rounded-lg border border-rose-300 bg-rose-50/60 p-4 dark:border-rose-800 dark:bg-rose-950/30">
                            <h3 class="text-sm font-bold text-rose-900 dark:text-rose-200">
                                Minta Koreksi Berkas
                            </h3>
                            <label class="flex items-center gap-2 text-xs font-medium">
                                <input type="checkbox" bind:checked={revisionForm.revise_tata_tertib} />
                                Koreksi Tata Tertib
                            </label>
                            {#if revisionForm.revise_tata_tertib}
                                <textarea
                                    rows="2"
                                    bind:value={revisionForm.tata_tertib_note}
                                    placeholder="Alasan koreksi tata tertib..."
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs"
                                ></textarea>
                                <InputError message={revisionForm.errors.tata_tertib_note} />
                            {/if}

                            <label class="flex items-center gap-2 text-xs font-medium">
                                <input type="checkbox" bind:checked={revisionForm.revise_surat_pernyataan} />
                                Koreksi Surat Pernyataan Orang Tua
                            </label>
                            {#if revisionForm.revise_surat_pernyataan}
                                <textarea
                                    rows="2"
                                    bind:value={revisionForm.surat_pernyataan_note}
                                    placeholder="Alasan koreksi surat pernyataan..."
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs"
                                ></textarea>
                                <InputError message={revisionForm.errors.surat_pernyataan_note} />
                            {/if}
                            <InputError message={revisionForm.errors.revise_tata_tertib} />

                            <Button
                                type="submit"
                                loading={revisionForm.processing}
                                loadingText="Mengirim..."
                                class="w-full bg-rose-700 text-white hover:bg-rose-800"
                            >
                                Kirim Permintaan Koreksi
                            </Button>
                        </form>
                    </div>
                {/if}
            </section>

            {#if registration.payment.proof_url}
                <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                    <h2 class="text-base font-bold text-(--bbp-navy)">Verifikasi Pembayaran</h2>
                    <div class="text-xs space-y-1">
                        <p>Rekening tujuan: <strong>{registration.payment.bank_account ? `${registration.payment.bank_account.bank_name} ${registration.payment.bank_account.account_number}` : '-'}</strong></p>
                        <p>Pengirim: <strong>{registration.payment.sender_name ?? '-'}</strong> ({registration.payment.bank_name ?? '-'})</p>
                        <p>Tanggal transfer: {registration.payment.transferred_at ?? '-'} · Diupload: {formatDateTime(registration.payment.submitted_at)}</p>
                        <FileActionRow
                            class="mt-2"
                            fileName={registration.payment.proof_name ?? 'Bukti Transfer'}
                            downloadUrl={registration.payment.proof_url}
                            onpreview={() =>
                                openPreview(
                                    'Bukti Transfer',
                                    registration.payment.proof_name,
                                    registration.payment.proof_url,
                                )}
                        />
                    </div>

                    {#if registration.status === 'payment_verification'}
                        <div class="grid gap-4 border-t border-(--bbp-border) pt-4 md:grid-cols-2">
                            <form onsubmit={verifyPayment} class="space-y-2.5">
                                <Label for="verify_note">Catatan Pelunasan (Opsional)</Label>
                                <textarea
                                    id="verify_note"
                                    rows="2"
                                    bind:value={verifyPaymentForm.payment_note}
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs"
                                ></textarea>
                                <Button
                                    type="submit"
                                    loading={verifyPaymentForm.processing}
                                    loadingText="Memverifikasi..."
                                    class="w-full bg-emerald-700 text-white hover:bg-emerald-800"
                                >
                                    Nyatakan Lunas &amp; Buka Kelas
                                </Button>
                            </form>

                            <form onsubmit={rejectPayment} class="space-y-2.5">
                                <Label for="reject_note">Alasan Tolak Bukti</Label>
                                <textarea
                                    id="reject_note"
                                    rows="2"
                                    required
                                    bind:value={rejectPaymentForm.payment_note}
                                    placeholder="Mis. nominal tidak sesuai atau foto buram..."
                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs"
                                ></textarea>
                                <InputError message={rejectPaymentForm.errors.payment_note} />
                                <Button
                                    type="submit"
                                    loading={rejectPaymentForm.processing}
                                    loadingText="Menolak..."
                                    class="w-full bg-rose-700 text-white hover:bg-rose-800"
                                >
                                    Tolak Bukti Transfer
                                </Button>
                            </form>
                        </div>
                    {/if}
                </section>
            {/if}
        </div>

        <aside class="lg:col-span-5">
            <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">Rincian Kelas &amp; Investasi</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-(--bbp-muted)">Kelas</span>
                        <span class="font-semibold">{registration.course_class?.name ?? '-'}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-(--bbp-muted)">Gelombang</span>
                        <span>{registration.wave_name}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-(--bbp-muted)">Skema</span>
                        <span>
                            {registration.purchase_type === 'package'
                                ? 'Paket 1 Kelas Penuh'
                                : `${registration.meeting_count ?? 1} Pertemuan`}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-(--bbp-muted)">Subtotal</span>
                        <span>{formatRupiah(registration.subtotal_amount)}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-(--bbp-muted)">Investasi Pendaftaran</span>
                        <span>{formatRupiah(registration.registration_fee_amount)}</span>
                    </div>
                    {#if registration.merchandise_amount > 0 && registration.merchandise_items.length > 0}
                        <div class="border-t border-(--bbp-border)/70 pt-2 space-y-1">
                            <div class="flex justify-between">
                                <span class="font-medium text-(--bbp-navy)">Merchandise</span>
                                <span class="font-medium tabular-nums">
                                    {formatRupiah(registration.merchandise_amount)}
                                </span>
                            </div>
                            {#each registration.merchandise_items as item, idx (`${item.name}-${idx}`)}
                                <div class="flex justify-between text-xs text-(--bbp-muted)">
                                    <span>{item.name} × {item.qty}</span>
                                    <span class="tabular-nums">{formatRupiah(item.subtotal)}</span>
                                </div>
                            {/each}
                        </div>
                    {/if}
                    <div class="border-t border-(--bbp-border) pt-2 flex justify-between font-bold">
                        <span>Total</span>
                        <span class="text-lg text-[#0B3D91] dark:text-sky-300">
                            {formatRupiah(registration.total_amount)}
                        </span>
                    </div>
                </div>

                {#if registration.items.length > 0}
                    <div class="border-t border-(--bbp-border) pt-3 space-y-1.5">
                        <p class="text-xs font-semibold text-(--bbp-navy)">Pertemuan Berurutan:</p>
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

<ConfirmDeleteDialog
    bind:open={confirmDeleteOpen}
    title="Hapus Pendaftaran"
    description={`Pendaftaran ${registration.registration_number} akan dihapus dan kuota kelas otomatis dikembalikan.`}
    loading={deleting}
    onConfirm={confirmDeleteRegistration}
/>
