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
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import Download from '@lucide/svelte/icons/download';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Eye from '@lucide/svelte/icons/eye';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import FileText from '@lucide/svelte/icons/file-text';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        finalProjectStatusMeta,
        formatDateTime,
        getStatusMeta,
    } from '@/lib/registration';

    interface SubmissionRow {
        id: string;
        participant_code: string | null;
        participant_name: string;
        participant_email: string;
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

    interface ClassOption {
        id: string;
        name: string;
    }

    interface GradeReportItem {
        material_id: string;
        meeting_label: string;
        title: string;
        status: string;
        score: number | null;
        reviewed_at: string | null;
    }

    interface GradeReportRow {
        user_id: string;
        participant_code: string | null;
        participant_name: string;
        participant_email: string;
        course_class_id: string;
        class_name: string;
        total_assignments: number;
        submitted_count: number;
        approved_count: number;
        average_score: number | null;
        final_project_status: string;
        final_project_score: number | null;
        items: GradeReportItem[];
    }

    let {
        submissions = [],
        enrollments = [],
        certificates = [],
        classes = [],
        gradeReports = [],
    }: {
        submissions?: SubmissionRow[];
        enrollments?: EnrollmentOption[];
        certificates?: CertificateRow[];
        classes?: ClassOption[];
        gradeReports?: GradeReportRow[];
    } = $props();

    type ActiveTab = 'assignments' | 'final_projects' | 'report' | 'certificates';
    let activeTab = $state<ActiveTab>('assignments');
    let searchQuery = $state('');
    let classFilter = $state<string>('all');
    let statusFilter = $state<'all' | 'submitted' | 'approved' | 'needs_revision'>('all');
    let reportClassFilter = $state<string>('all');
    let expandedReportKey = $state<string | null>(null);

    let previewOpen = $state(false);
    let previewSubmission = $state<SubmissionRow | null>(null);

    function isImageFile(name: string): boolean {
        return /\.(jpe?g|png|webp|gif|svg)$/i.test(name);
    }

    function isPdfFile(name: string): boolean {
        return /\.pdf$/i.test(name);
    }

    function openPreview(submission: SubmissionRow): void {
        previewSubmission = submission;
        previewOpen = true;
    }

    const pendingAssignmentsCount = $derived(
        submissions.filter((s) => s.submission_type === 'assignment' && s.status === 'submitted').length,
    );
    const pendingFinalProjectsCount = $derived(
        submissions.filter((s) => s.submission_type === 'final_project' && s.status === 'submitted').length,
    );

    const activeSubmissionType = $derived(
        activeTab === 'assignments' ? 'assignment' : 'final_project',
    );

    const tabSubmissions = $derived(
        submissions.filter((s) => s.submission_type === activeSubmissionType),
    );

    const filteredSubmissions = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        return tabSubmissions.filter((s) => {
            if (statusFilter !== 'all' && s.status !== statusFilter) return false;
            if (classFilter !== 'all' && s.class_name !== classFilter) return false;
            if (q) {
                const haystack = [
                    s.participant_name,
                    s.participant_code ?? '',
                    s.participant_email,
                    s.class_name,
                    s.meeting_label ?? '',
                    s.material_title ?? '',
                ]
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    });

    const filteredReports = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        return gradeReports.filter((r) => {
            if (reportClassFilter !== 'all' && r.course_class_id !== reportClassFilter) return false;
            if (q) {
                const haystack = [
                    r.participant_name,
                    r.participant_code ?? '',
                    r.participant_email,
                    r.class_name,
                ]
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    });

    const exportCsvUrl = $derived(
        reportClassFilter === 'all'
            ? '/admin/final-projects/report/export'
            : `/admin/final-projects/report/export?class_id=${encodeURIComponent(reportClassFilter)}`,
    );

    let reviewDialogOpen = $state(false);
    let activeReviewSubmission = $state<SubmissionRow | null>(null);
    const reviewForm = useForm<{
        status: 'approved' | 'needs_revision';
        score: string;
        feedback: string;
    }>({
        status: 'approved',
        score: '',
        feedback: '',
    });

    function openReviewDialog(submission: SubmissionRow, defaultStatus: 'approved' | 'needs_revision') {
        activeReviewSubmission = submission;
        reviewForm.clearErrors();
        reviewForm.status = defaultStatus;
        reviewForm.score = submission.score ?? '';
        reviewForm.feedback = submission.feedback ?? '';
        reviewDialogOpen = true;
    }

    function submitReview(e: SubmitEvent) {
        e.preventDefault();
        if (!activeReviewSubmission) return;

        reviewForm.post(`/admin/final-projects/${activeReviewSubmission.id}/review`, {
            preserveScroll: true,
            onSuccess: () => {
                reviewDialogOpen = false;
                activeReviewSubmission = null;
            },
        });
    }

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

    function deleteCertificate(cert: CertificateRow) {
        if (!confirm(`Hapus ${cert.document_type === 'transcript' ? 'transkrip' : 'sertifikat'} milik ${cert.participant_name}?`)) {
            return;
        }
        router.delete(`/admin/certificates/${cert.id}`);
    }
</script>

<AppHead title="Tugas, Nilai & Sertifikat" />

<div class="flex flex-1 flex-col gap-6 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
                Tugas, Penilaian &amp; Sertifikat
            </h1>
            <p class="text-sm text-(--bbp-muted)">
                Setujui dan beri nilai tugas peserta, pantau rekap nilai, serta terbitkan sertifikat dan transkrip.
            </p>
        </div>

        <div
            role="tablist"
            aria-label="Navigasi bagian tugas dan sertifikat"
            class="inline-flex flex-wrap gap-1 rounded-lg border border-(--bbp-border) bg-(--bbp-surface) p-1"
        >
            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'assignments'}
                onclick={() => (activeTab = 'assignments')}
                class="inline-flex h-9 items-center gap-2 rounded-md px-3 text-xs font-semibold transition-colors {activeTab === 'assignments'
                    ? 'bg-[#0B3D91] text-white'
                    : 'text-(--bbp-text) hover:bg-(--bbp-bg)'}"
            >
                Tugas Pertemuan
                {#if pendingAssignmentsCount > 0}
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {activeTab === 'assignments'
                            ? 'bg-amber-400 text-slate-950'
                            : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'}"
                    >
                        {pendingAssignmentsCount}
                    </span>
                {/if}
            </button>
            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'final_projects'}
                onclick={() => (activeTab = 'final_projects')}
                class="inline-flex h-9 items-center gap-2 rounded-md px-3 text-xs font-semibold transition-colors {activeTab === 'final_projects'
                    ? 'bg-[#0B3D91] text-white'
                    : 'text-(--bbp-text) hover:bg-(--bbp-bg)'}"
            >
                Tugas Akhir
                {#if pendingFinalProjectsCount > 0}
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {activeTab === 'final_projects'
                            ? 'bg-amber-400 text-slate-950'
                            : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'}"
                    >
                        {pendingFinalProjectsCount}
                    </span>
                {/if}
            </button>
            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'report'}
                onclick={() => (activeTab = 'report')}
                class="inline-flex h-9 items-center rounded-md px-3 text-xs font-semibold transition-colors {activeTab === 'report'
                    ? 'bg-[#0B3D91] text-white'
                    : 'text-(--bbp-text) hover:bg-(--bbp-bg)'}"
            >
                Laporan Nilai
            </button>
            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'certificates'}
                onclick={() => (activeTab = 'certificates')}
                class="inline-flex h-9 items-center rounded-md px-3 text-xs font-semibold transition-colors {activeTab === 'certificates'
                    ? 'bg-[#0B3D91] text-white'
                    : 'text-(--bbp-text) hover:bg-(--bbp-bg)'}"
            >
                Sertifikat &amp; Transkrip
            </button>
        </div>
    </div>

    {#if activeTab === 'assignments' || activeTab === 'final_projects'}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-(--bbp-muted)" aria-hidden="true" />
                        <Input
                            type="search"
                            bind:value={searchQuery}
                            placeholder="Cari siswa, ID, atau kelas..."
                            aria-label="Cari berdasarkan siswa atau kelas"
                            class="h-9 w-64 bg-(--bbp-surface) pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Filter kelas"
                        bind:value={classFilter}
                        class="h-9 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 text-xs font-medium text-(--bbp-text)"
                    >
                        <option value="all">Semua Kelas</option>
                        {#each classes as cls (cls.id)}
                            <option value={cls.name}>{cls.name}</option>
                        {/each}
                    </select>
                    <select
                        aria-label="Filter status review"
                        bind:value={statusFilter}
                        class="h-9 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 text-xs font-medium text-(--bbp-text)"
                    >
                        <option value="all">Semua Status</option>
                        <option value="submitted">Menunggu Review</option>
                        <option value="approved">Disetujui</option>
                        <option value="needs_revision">Perlu Revisi</option>
                    </select>
                </div>
                <p class="text-xs text-(--bbp-muted)">
                    Menampilkan {filteredSubmissions.length} dari {tabSubmissions.length} pengumpulan
                </p>
            </div>

            {#if filteredSubmissions.length === 0}
                <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-8 text-center text-sm text-(--bbp-muted)">
                    {tabSubmissions.length === 0
                        ? activeTab === 'assignments'
                            ? 'Belum ada tugas pertemuan yang diupload peserta.'
                            : 'Belum ada tugas akhir yang diupload peserta.'
                        : 'Tidak ada pengumpulan yang sesuai pencarian atau filter saat ini.'}
                </div>
            {:else}
                <div class="space-y-3">
                    {#each filteredSubmissions as sub (sub.id)}
                        {@const meta = getStatusMeta(finalProjectStatusMeta, sub.status)}
                        <div class="flex flex-col gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-(--bbp-text)">{sub.participant_name}</span>
                                    <span class="rounded bg-(--bbp-bg) px-1.5 py-0.5 font-mono text-[11px] text-(--bbp-muted)">
                                        {sub.participant_code ?? 'Belum ada ID'}
                                    </span>
                                    <span class="text-xs text-(--bbp-muted)">{sub.participant_email}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {meta.className}">
                                        {meta.label}
                                    </span>
                                </div>
                                <p class="text-xs text-(--bbp-muted)">
                                    <strong class="text-(--bbp-text)">{sub.class_name}</strong>
                                    {#if sub.meeting_label} · {sub.meeting_label}{/if}
                                    {#if sub.material_title} ({sub.material_title}){/if}
                                    · {formatDateTime(sub.created_at)}
                                    {#if sub.score !== null && sub.score !== ''} · Nilai: <strong class="text-(--bbp-text)">{sub.score}/100</strong>{/if}
                                </p>
                                {#if sub.note}
                                    <p class="text-xs text-(--bbp-text)">Catatan peserta: {sub.note}</p>
                                {/if}
                                {#if sub.feedback}
                                    <p class="text-xs text-(--bbp-muted)">Feedback: {sub.feedback}</p>
                                {/if}
                                <div class="flex flex-wrap items-center gap-3 pt-0.5">
                                    <button
                                        type="button"
                                        onclick={() => openPreview(sub)}
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-(--bbp-blue) hover:underline"
                                    >
                                        <Eye class="size-3.5" aria-hidden="true" />
                                        Lihat File ({sub.file_name})
                                    </button>
                                    <a href={sub.download_url} class="inline-flex items-center gap-1 text-xs text-(--bbp-muted) hover:text-(--bbp-text) hover:underline">
                                        <Download class="size-3" aria-hidden="true" />
                                        Unduh
                                    </a>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    onclick={() => openReviewDialog(sub, 'approved')}
                                    class="h-8 bg-emerald-700 px-3 text-xs text-white hover:bg-emerald-800"
                                >
                                    Nilai / Setujui
                                </Button>
                                <Button
                                    type="button"
                                    onclick={() => openReviewDialog(sub, 'needs_revision')}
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
    {:else if activeTab === 'report'}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-(--bbp-muted)" aria-hidden="true" />
                        <Input
                            type="search"
                            bind:value={searchQuery}
                            placeholder="Cari siswa, ID, atau kelas..."
                            aria-label="Cari siswa atau kelas pada laporan nilai"
                            class="h-9 w-64 bg-(--bbp-surface) pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Filter kelas laporan nilai"
                        bind:value={reportClassFilter}
                        class="h-9 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 text-xs font-medium text-(--bbp-text)"
                    >
                        <option value="all">Semua Kelas</option>
                        {#each classes as cls (cls.id)}
                            <option value={cls.id}>{cls.name}</option>
                        {/each}
                    </select>
                    <span class="text-xs text-(--bbp-muted)">
                        {filteredReports.length} peserta terdaftar
                    </span>
                </div>

                <a
                    href={exportCsvUrl}
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-(--bbp-blue) bg-(--bbp-surface) px-3 text-xs font-semibold text-(--bbp-blue) transition-colors hover:bg-(--bbp-blue)/5"
                >
                    <FileSpreadsheet class="size-3.5" aria-hidden="true" />
                    Unduh Laporan CSV
                </a>
            </div>

            {#if filteredReports.length === 0}
                <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-8 text-center text-sm text-(--bbp-muted)">
                    Belum ada peserta dengan pendaftaran lunas untuk ditampilkan pada laporan nilai.
                </div>
            {:else}
                <div class="overflow-x-auto rounded-xl border border-(--bbp-border) bg-(--bbp-surface)">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-muted)">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Peserta</th>
                                <th class="px-4 py-3 font-semibold">Kelas</th>
                                <th class="px-4 py-3 font-semibold">Tugas Disetujui</th>
                                <th class="px-4 py-3 font-semibold">Rata-rata Nilai</th>
                                <th class="px-4 py-3 font-semibold">Tugas Akhir</th>
                                <th class="px-4 py-3 text-right font-semibold">Rincian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-(--bbp-border)">
                            {#each filteredReports as row (`${row.user_id}|${row.course_class_id}`)}
                                {@const rowKey = `${row.user_id}|${row.course_class_id}`}
                                {@const isExpanded = expandedReportKey === rowKey}
                                {@const finalMeta = row.final_project_status !== 'none' ? getStatusMeta(finalProjectStatusMeta, row.final_project_status) : null}
                                <tr class="hover:bg-(--bbp-bg)/60">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-(--bbp-text)">{row.participant_name}</p>
                                        <p class="text-[11px] text-(--bbp-muted)">
                                            <span class="font-mono">{row.participant_code ?? '-'}</span> · {row.participant_email}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-(--bbp-text)">{row.class_name}</td>
                                    <td class="px-4 py-3 tabular-nums text-(--bbp-text)">
                                        {row.approved_count} / {row.total_assignments}
                                    </td>
                                    <td class="px-4 py-3 font-bold tabular-nums text-(--bbp-navy)">
                                        {row.average_score !== null ? `${row.average_score} / 100` : '-'}
                                    </td>
                                    <td class="px-4 py-3">
                                        {#if finalMeta}
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {finalMeta.className}">
                                                {finalMeta.label}
                                                {#if row.final_project_score !== null}
                                                    ({row.final_project_score})
                                                {/if}
                                            </span>
                                        {:else}
                                            <span class="text-(--bbp-muted)">Belum ada</span>
                                        {/if}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        {#if row.items.length > 0}
                                            <button
                                                type="button"
                                                onclick={() => (expandedReportKey = isExpanded ? null : rowKey)}
                                                class="inline-flex items-center gap-1 rounded-md border border-(--bbp-border) px-2.5 py-1 text-[11px] font-semibold text-(--bbp-text) hover:border-(--bbp-blue)"
                                            >
                                                <span>{isExpanded ? 'Tutup' : 'Detail'}</span>
                                                <ChevronDown class="size-3.5 transition-transform {isExpanded ? 'rotate-180' : ''}" aria-hidden="true" />
                                            </button>
                                        {:else}
                                            <span class="text-(--bbp-muted)">-</span>
                                        {/if}
                                    </td>
                                </tr>
                                {#if isExpanded && row.items.length > 0}
                                    <tr class="bg-(--bbp-bg)/40">
                                        <td colspan="6" class="px-4 py-3">
                                            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                                {#each row.items as item (item.material_id)}
                                                    {@const itemMeta = item.status !== 'none' ? getStatusMeta(finalProjectStatusMeta, item.status) : null}
                                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-surface) px-3 py-2">
                                                        <div class="min-w-0">
                                                            <p class="truncate font-semibold text-(--bbp-text)">{item.meeting_label}</p>
                                                            <p class="truncate text-[11px] text-(--bbp-muted)">{item.title}</p>
                                                        </div>
                                                        <div class="shrink-0 text-right">
                                                            {#if itemMeta}
                                                                <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold {itemMeta.className}">
                                                                    {itemMeta.label}
                                                                </span>
                                                                <p class="mt-0.5 font-bold tabular-nums text-(--bbp-text)">
                                                                    {item.score !== null ? `${item.score}/100` : '-'}
                                                                </p>
                                                            {:else}
                                                                <span class="text-[11px] text-(--bbp-muted)">Belum upload</span>
                                                            {/if}
                                                        </div>
                                                    </div>
                                                {/each}
                                            </div>
                                        </td>
                                    </tr>
                                {/if}
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}
        </section>
    {:else}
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
    {/if}
</div>

<Dialog bind:open={previewOpen}>
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
        {#if previewSubmission}
            {@const inlineUrl = `${previewSubmission.download_url}?inline=1`}
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-(--bbp-bg) px-2 py-0.5 text-[11px] font-semibold text-(--bbp-text)">
                        {previewSubmission.submission_type === 'assignment' ? 'Tugas Pertemuan' : 'Tugas Akhir'}
                    </span>
                    <span class="font-mono text-xs text-(--bbp-muted)">
                        {previewSubmission.participant_code ?? '-'}
                    </span>
                </div>
                <DialogTitle class="break-all text-sm font-bold">
                    {previewSubmission.file_name}
                </DialogTitle>
                <DialogDescription class="text-xs text-(--bbp-muted)">
                    {previewSubmission.participant_name} ({previewSubmission.participant_email}) · {previewSubmission.class_name}
                    {#if previewSubmission.meeting_label} · {previewSubmission.meeting_label}{/if}
                </DialogDescription>
            </div>

            <div class="mt-2 overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-bg)">
                {#if isImageFile(previewSubmission.file_name)}
                    <div class="flex items-center justify-center bg-slate-950/5 p-3 dark:bg-slate-950/40">
                        <img
                            src={inlineUrl}
                            alt={previewSubmission.file_name}
                            class="max-h-[60vh] w-auto max-w-full rounded object-contain"
                        />
                    </div>
                {:else if isPdfFile(previewSubmission.file_name)}
                    <iframe
                        src={inlineUrl}
                        title={previewSubmission.file_name}
                        class="h-[65vh] w-full bg-white"
                    ></iframe>
                {:else}
                    <div class="flex flex-col items-center justify-center gap-2 p-10 text-center text-sm text-(--bbp-muted)">
                        <FileText class="size-10 opacity-60" aria-hidden="true" />
                        <p>Format file ini ({previewSubmission.file_name.split('.').pop()?.toUpperCase() ?? 'FILE'}) tidak dapat dipratinjau langsung di browser.</p>
                    </div>
                {/if}
            </div>

            <DialogFooter class="mt-2 gap-2 sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" asChild>
                        {#snippet children(props)}
                            <a {...props} href={previewSubmission?.download_url}>
                                <Download class="mr-1.5 size-4" aria-hidden="true" />
                                Unduh
                            </a>
                        {/snippet}
                    </Button>
                    <Button variant="outline" asChild>
                        {#snippet children(props)}
                            <a
                                {...props}
                                href={inlineUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <ExternalLink class="mr-1.5 size-4" aria-hidden="true" />
                                Buka di Tab Baru
                            </a>
                        {/snippet}
                    </Button>
                </div>
                <Button type="button" onclick={() => (previewOpen = false)}>Tutup</Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={reviewDialogOpen}>
    <DialogContent class="sm:max-w-md">
        <div class="space-y-1.5">
            <DialogTitle>
                {activeReviewSubmission?.submission_type === 'assignment'
                    ? 'Review & Penilaian Tugas'
                    : 'Review & Penilaian Tugas Akhir'}
            </DialogTitle>
            <DialogDescription>
                {#if activeReviewSubmission}
                    {activeReviewSubmission.participant_name} · {activeReviewSubmission.class_name}
                    {#if activeReviewSubmission.meeting_label} · {activeReviewSubmission.meeting_label}{/if}
                {/if}
            </DialogDescription>
        </div>

        <form onsubmit={submitReview} class="space-y-4">
            <div class="grid gap-1.5">
                <Label for="review_status">Keputusan Review</Label>
                <select
                    id="review_status"
                    bind:value={reviewForm.status}
                    class="h-10 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm"
                >
                    <option value="approved">
                        {activeReviewSubmission?.submission_type === 'assignment'
                            ? 'Setujui (Otomatis Selesai & Buka Materi Berikutnya)'
                            : 'Setujui Tugas Akhir'}
                    </option>
                    <option value="needs_revision">Minta Revisi</option>
                </select>
                <InputError message={reviewForm.errors.status} />
            </div>

            <div class="grid gap-1.5">
                <Label for="review_score">Nilai (0 - 100)</Label>
                <Input
                    id="review_score"
                    type="number"
                    min="0"
                    max="100"
                    step="1"
                    bind:value={reviewForm.score}
                    placeholder="Contoh: 85"
                    class="bg-(--bbp-bg)"
                />
                <InputError message={reviewForm.errors.score} />
            </div>

            <div class="grid gap-1.5">
                <Label for="review_feedback">Feedback untuk Peserta (Opsional)</Label>
                <textarea
                    id="review_feedback"
                    rows="3"
                    bind:value={reviewForm.feedback}
                    placeholder="Catatan penilaian atau arahan revisi..."
                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-sm"
                ></textarea>
                <InputError message={reviewForm.errors.feedback} />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onclick={() => (reviewDialogOpen = false)}
                >
                    Batal
                </Button>
                <Button
                    type="submit"
                    loading={reviewForm.processing}
                    loadingText="Menyimpan..."
                    class={reviewForm.status === 'approved'
                        ? 'bg-emerald-700 text-white hover:bg-emerald-800'
                        : 'bg-rose-700 text-white hover:bg-rose-800'}
                >
                    Simpan Penilaian
                </Button>
            </DialogFooter>
        </form>
    </DialogContent>
</Dialog>
