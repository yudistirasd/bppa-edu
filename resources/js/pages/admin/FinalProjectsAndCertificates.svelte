<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Tugas Akhir & Sertifikat', href: '/admin/final-projects' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { router, useForm } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import {
        finalProjectStatusMeta,
        formatDateTime,
        getStatusMeta,
    } from '@/lib/registration';

    interface SubmissionRow {
        id: string;
        participant_code: string | null;
        participant_name: string;
        class_name: string;
        meeting_label: string | null;
        material_title: string | null;
        submission_type: 'assignment' | 'final_project';
        file_name: string;
        download_url: string;
        note: string | null;
        status: string;
        score: string | null;
        feedback: string | null;
        created_at: string | null;
    }

    interface EnrollmentOption {
        user_id: string;
        participant_code: string | null;
        participant_name: string;
        course_class_id: string;
        class_name: string;
        wave_name: string;
    }

    interface CertificateRow {
        id: string;
        participant_code: string | null;
        participant_name: string;
        class_name: string;
        document_type: 'certificate' | 'transcript';
        document_number: string | null;
        file_name: string;
        download_url: string;
        issued_at: string | null;
    }

    let {
        submissions = [],
        enrollments = [],
        certificates = [],
    }: {
        submissions?: SubmissionRow[];
        enrollments?: EnrollmentOption[];
        certificates?: CertificateRow[];
    } = $props();

    let selectedEnrollmentKey = $state(
        untrack(() =>
            enrollments[0] ? `${enrollments[0].user_id}|${enrollments[0].course_class_id}` : '',
        ),
    );

    const certForm = useForm<{
        user_id: string;
        course_class_id: string;
        document_type: 'certificate' | 'transcript';
        document_number: string;
        document_file: File | null;
    }>(
        untrack(() => ({
            user_id: enrollments[0]?.user_id ?? '',
            course_class_id: enrollments[0]?.course_class_id ?? '',
            document_type: 'certificate' as const,
            document_number: '',
            document_file: null,
        })),
    );

    function handleEnrollmentChange(value: string) {
        selectedEnrollmentKey = value;
        const [userId = '', classId = ''] = value.split('|');
        certForm.user_id = userId;
        certForm.course_class_id = classId;
    }

    function submitCertificate(e: SubmitEvent) {
        e.preventDefault();
        certForm.post('/admin/certificates', {
            forceFormData: true,
            onSuccess: () => {
                certForm.document_number = '';
                certForm.document_file = null;
            },
        });
    }

    function reviewSubmission(submission: SubmissionRow, status: 'approved' | 'needs_revision') {
        const score = prompt('Nilai (opsional):', submission.score ?? '') ?? submission.score ?? '';
        const feedback = prompt('Feedback untuk peserta (opsional):', submission.feedback ?? '') ?? submission.feedback ?? '';

        router.post(`/admin/final-projects/${submission.id}/review`, {
            status,
            score,
            feedback,
        });
    }

    function deleteCertificate(cert: CertificateRow) {
        if (!confirm(`Hapus ${cert.document_type === 'transcript' ? 'transkrip' : 'sertifikat'} milik ${cert.participant_name}?`)) {
            return;
        }
        router.delete(`/admin/certificates/${cert.id}`);
    }
</script>

<AppHead title="Tugas Akhir & Sertifikat" />

<div class="flex flex-1 flex-col gap-6 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Tugas Akhir, Sertifikat &amp; Transkrip
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Review pengumpulan tugas akhir peserta dan terbitkan sertifikat serta transkrip nilai ke Cloudflare R2.
        </p>
    </div>

    <section class="space-y-3">
        <h2 class="text-lg font-bold text-(--bbp-navy)">Pengumpulan Tugas Akhir</h2>
        {#if submissions.length === 0}
            <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-8 text-center text-sm text-(--bbp-muted)">
                Belum ada tugas akhir yang diupload peserta.
            </div>
        {:else}
            <div class="space-y-3">
                {#each submissions as sub (sub.id)}
                    {@const meta = getStatusMeta(finalProjectStatusMeta, sub.status)}
                    <div class="flex flex-col gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded px-2 py-0.5 text-[11px] font-semibold {sub.submission_type === 'assignment'
                                        ? 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300'
                                        : 'bg-(--bbp-gold-soft) text-(--bbp-gold)'}"
                                >
                                    {sub.submission_type === 'assignment' ? 'Tugas' : 'Tugas Akhir'}
                                </span>
                                <span class="text-sm font-bold text-(--bbp-text)">{sub.participant_name}</span>
                                <span class="font-mono text-xs text-(--bbp-muted)">ID: {sub.participant_code ?? '-'}</span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {meta.className}">
                                    {meta.label}
                                </span>
                            </div>
                            <p class="text-xs text-(--bbp-muted)">
                                {sub.class_name}
                                {#if sub.meeting_label} · {sub.meeting_label}{/if}
                                · {formatDateTime(sub.created_at)}
                                {#if sub.score} · Nilai: <strong class="text-(--bbp-text)">{sub.score}</strong>{/if}
                            </p>
                            {#if sub.note}
                                <p class="text-xs text-(--bbp-text)">Catatan peserta: {sub.note}</p>
                            {/if}
                            {#if sub.feedback}
                                <p class="text-xs text-(--bbp-muted)">Feedback: {sub.feedback}</p>
                            {/if}
                            <a href={sub.download_url} class="inline-flex items-center gap-1.5 text-xs font-semibold text-(--bbp-blue) hover:underline">
                                <Download class="size-3.5" aria-hidden="true" />
                                {sub.file_name}
                            </a>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                onclick={() => reviewSubmission(sub, 'approved')}
                                class="h-8 bg-emerald-700 px-3 text-xs text-white hover:bg-emerald-800"
                            >
                                Setujui / Nilai
                            </Button>
                            <Button
                                type="button"
                                onclick={() => reviewSubmission(sub, 'needs_revision')}
                                class="h-8 bg-rose-700 px-3 text-xs text-white hover:bg-rose-800"
                            >
                                Minta Revisi
                            </Button>
                        </div>
                    </div>
                {/each}
            </div>
        {/if}
    </section>

    <section class="grid gap-5 lg:grid-cols-12">
        <form
            onsubmit={submitCertificate}
            class="space-y-4 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 lg:col-span-5"
        >
            <h2 class="text-base font-bold text-(--bbp-navy)">Upload Sertifikat / Transkrip</h2>
            <div class="grid gap-1.5">
                <Label for="enrollment_select">Peserta &amp; Kelas (Lunas)</Label>
                <select
                    id="enrollment_select"
                    value={selectedEnrollmentKey}
                    onchange={(e) => handleEnrollmentChange((e.currentTarget as HTMLSelectElement).value)}
                    required
                    class="h-10 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm"
                >
                    {#each enrollments as enr (`${enr.user_id}|${enr.course_class_id}`)}
                        <option value={`${enr.user_id}|${enr.course_class_id}`}>
                            {enr.participant_name} ({enr.participant_code ?? '-'}) — {enr.class_name}
                        </option>
                    {/each}
                </select>
            </div>
            <div class="grid gap-1.5">
                <Label for="document_type">Jenis Dokumen</Label>
                <select
                    id="document_type"
                    bind:value={certForm.document_type}
                    class="h-10 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm"
                >
                    <option value="certificate">Sertifikat</option>
                    <option value="transcript">Transkrip Nilai</option>
                </select>
            </div>
            <div class="grid gap-1.5">
                <Label for="document_number">Nomor Dokumen (Opsional)</Label>
                <Input id="document_number" bind:value={certForm.document_number} class="bg-(--bbp-bg)" />
            </div>
            <div class="grid gap-1.5">
                <Label for="document_file">File Dokumen (PDF/JPG/PNG, maks. 10 MB)</Label>
                <input
                    id="document_file"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    required
                    onchange={(e) => {
                        certForm.document_file = (e.currentTarget as HTMLInputElement).files?.[0] ?? null;
                    }}
                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs"
                />
                <InputError message={certForm.errors.document_file} />
            </div>
            <Button
                type="submit"
                loading={certForm.processing}
                loadingText="Menerbitkan..."
                disabled={enrollments.length === 0}
                class="w-full bg-[#0B3D91] text-white hover:bg-[#082E70]"
            >
                Terbitkan Dokumen
            </Button>
        </form>

        <div class="space-y-3 lg:col-span-7">
            <h2 class="text-base font-bold text-(--bbp-navy)">Dokumen Terbit</h2>
            {#each certificates as cert (cert.id)}
                <div class="flex flex-col gap-2 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-0.5 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-(--bbp-gold-soft) px-2 py-0.5 text-[11px] font-semibold text-(--bbp-gold)">
                                {cert.document_type === 'transcript' ? 'Transkrip' : 'Sertifikat'}
                            </span>
                            <span class="text-sm font-bold text-(--bbp-text)">{cert.participant_name}</span>
                            <span class="font-mono text-(--bbp-muted)">({cert.participant_code ?? '-'})</span>
                        </div>
                        <p class="text-(--bbp-muted)">
                            {cert.class_name}
                            {#if cert.document_number} · No: {cert.document_number}{/if}
                            · {formatDateTime(cert.issued_at)}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            href={cert.download_url}
                            class="inline-flex h-8 items-center gap-1 rounded-md border border-(--bbp-blue) px-2.5 text-xs font-semibold text-(--bbp-blue)"
                        >
                            <Download class="size-3.5" aria-hidden="true" />
                            Unduh
                        </a>
                        <button
                            type="button"
                            onclick={() => deleteCertificate(cert)}
                            aria-label="Hapus dokumen"
                            class="inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) text-rose-600 hover:bg-rose-50"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            {:else}
                <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-8 text-center text-sm text-(--bbp-muted)">
                    Belum ada sertifikat atau transkrip yang diterbitkan.
                </div>
            {/each}
        </div>
    </section>
</div>
