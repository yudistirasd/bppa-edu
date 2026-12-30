<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Kelas Saya', href: '/peserta/kelas' },
            { title: 'Materi', href: '#' },
        ],
    };
</script>

<script lang="ts">
    import { Link, router, useForm } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Download from '@lucide/svelte/icons/download';
    import Lock from '@lucide/svelte/icons/lock';
    import LockOpen from '@lucide/svelte/icons/lock-open';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import {
        finalProjectStatusMeta,
        formatDateTime,
        getStatusMeta,
    } from '@/lib/registration';

    interface MaterialRow {
        id: string;
        meeting_label: string;
        title: string;
        cover_url: string | null;
        targets: string[];
        deliverable: string;
        is_purchased: boolean;
        is_completed: boolean;
        is_unlocked: boolean;
        lock_reason: 'payment' | 'previous' | null;
        has_material_file: boolean;
        material_file_name: string | null;
        has_assignment: boolean;
        requires_assignment_approval: boolean;
        assignment_status: 'none' | 'submitted' | 'needs_revision' | 'approved';
        can_complete: boolean;
        assignment_instruction: string | null;
        has_assignment_file: boolean;
        assignment_file_name: string | null;
        is_final_project: boolean;
    }

    interface SubmissionRow {
        id: string;
        course_material_id: string | null;
        submission_type: 'assignment' | 'final_project';
        file_name: string;
        download_url: string;
        note: string | null;
        status: string;
        score: string | null;
        feedback: string | null;
        created_at: string | null;
    }

    let {
        courseClass,
        materials = [],
        submissions = [],
    }: {
        courseClass: {
            id: string;
            name: string;
            category: string;
            summary: string;
            cover_url: string | null;
            has_final_project: boolean;
            final_project_brief: string | null;
            total_meetings: number;
            has_paid_access: boolean;
            unlocked_count: number;
            completed_count: number;
        };
        materials?: MaterialRow[];
        submissions?: SubmissionRow[];
    } = $props();

    let currentIndex = $state(0);
    let completing = $state(false);

    const safeIndex = $derived(
        materials.length === 0 ? 0 : Math.min(Math.max(0, currentIndex), materials.length - 1),
    );
    const activeMaterial = $derived(materials[safeIndex] ?? null);
    const nextMaterial = $derived(materials[safeIndex + 1] ?? null);
    const progressPercent = $derived(
        materials.length === 0 ? 0 : Math.round((courseClass.completed_count / materials.length) * 100),
    );
    const activeSubmissions = $derived(
        activeMaterial
            ? submissions.filter(
                  (sub) =>
                      sub.course_material_id === activeMaterial.id ||
                      (activeMaterial.is_final_project &&
                          sub.course_material_id === null &&
                          sub.submission_type === 'final_project'),
              )
            : [],
    );

    const finalProjectForm = useForm<{
        course_material_id: string | null;
        final_project_file: File | null;
        note: string;
    }>({
        course_material_id: null,
        final_project_file: null,
        note: '',
    });

    function goPrev() {
        if (safeIndex > 0) {
            currentIndex = safeIndex - 1;
        }
    }

    function goNext() {
        if (nextMaterial && nextMaterial.is_unlocked) {
            currentIndex = safeIndex + 1;
        }
    }

    function markCompleteAndNext() {
        if (!activeMaterial || !activeMaterial.is_unlocked || completing) {
            return;
        }
        completing = true;
        router.post(
            `/peserta/materi/${activeMaterial.id}/complete`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (nextMaterial && nextMaterial.is_purchased) {
                        currentIndex = safeIndex + 1;
                    }
                },
                onFinish: () => {
                    completing = false;
                },
            },
        );
    }

    function submitFinalProject(e: SubmitEvent) {
        e.preventDefault();
        finalProjectForm.course_material_id = activeMaterial?.id ?? null;
        finalProjectForm.post(`/peserta/kelas/${courseClass.id}/tugas-akhir`, {
            forceFormData: true,
            onSuccess: () => {
                finalProjectForm.reset();
            },
        });
    }
</script>

<AppHead title={courseClass.name} />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <section class="overflow-hidden rounded-2xl border border-(--bbp-border) bg-(--bbp-surface)">
        <div class="grid gap-4 p-4 sm:grid-cols-12 sm:items-center sm:p-5">
            {#if courseClass.cover_url}
                <div class="aspect-1055/1491 w-28 overflow-hidden rounded-xl bg-[#072963] sm:col-span-2 sm:w-full">
                    <img
                        src={courseClass.cover_url}
                        alt={`Cover ${courseClass.name}`}
                        class="h-full w-full object-contain object-center"
                    />
                </div>
            {/if}

            <div class="space-y-2 {courseClass.cover_url ? 'sm:col-span-10' : 'sm:col-span-12'}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-(--bbp-muted)">
                            {courseClass.category} · {courseClass.unlocked_count}/{materials.length} dibeli · {courseClass.completed_count}/{materials.length} selesai
                        </p>
                        <h1 class="mt-0.5 text-2xl font-bold tracking-tight text-(--bbp-navy)">
                            {courseClass.name}
                        </h1>
                        <p class="mt-1 max-w-2xl text-sm text-(--bbp-muted)">
                            {courseClass.summary}
                        </p>
                    </div>

                    {#if courseClass.unlocked_count < materials.length}
                        <Link
                            href="/peserta/pendaftaran/baru"
                            class="inline-flex h-9 w-fit shrink-0 items-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white hover:bg-[#082E70]"
                        >
                            Buka Pertemuan Berikutnya
                        </Link>
                    {/if}
                </div>

                <div class="pt-1">
                    <div class="flex items-center justify-between text-xs font-medium text-(--bbp-navy)">
                        <span>Progres Belajar</span>
                        <span>{progressPercent}%</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-(--bbp-border)">
                        <div
                            class="h-full rounded-full bg-emerald-600 transition-all duration-300"
                            style={`width: ${progressPercent}%`}
                        ></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {#if materials.length > 0 && activeMaterial}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Navigasi pertemuan">
                {#each materials as item, index (item.id)}
                    {@const isActive = index === safeIndex}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        disabled={!item.is_unlocked}
                        onclick={() => {
                            if (item.is_unlocked) {
                                currentIndex = index;
                            }
                        }}
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition-colors {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : item.is_completed
                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:border-emerald-500 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                : item.is_unlocked
                                    ? 'border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) hover:border-(--bbp-blue)'
                                    : 'cursor-not-allowed border-dashed border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-muted) opacity-65'}"
                    >
                        {#if item.is_completed}
                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                        {:else if !item.is_unlocked}
                            <Lock class="size-3" aria-hidden="true" />
                        {/if}
                        <span>{item.meeting_label}</span>
                    </button>
                {/each}
            </div>

            <article class="overflow-hidden rounded-2xl border border-(--bbp-border) bg-(--bbp-surface)">
                <div class="grid md:grid-cols-12">
                    <div class="relative aspect-1055/1491 w-full bg-[#072963] md:col-span-4 md:aspect-auto md:min-h-80">
                        {#if activeMaterial.cover_url}
                            <img
                                src={activeMaterial.cover_url}
                                alt={`Cover ${activeMaterial.meeting_label}: ${activeMaterial.title}`}
                                class="h-full w-full object-contain object-center"
                            />
                        {:else}
                            <div class="flex h-full w-full flex-col items-center justify-center bg-[#0B3D91] p-6 text-center text-white">
                                <BookOpen class="size-10 text-amber-300" aria-hidden="true" />
                                <p class="mt-2 font-bold">{activeMaterial.meeting_label}</p>
                            </div>
                        {/if}
                    </div>

                    <div class="flex flex-col justify-between p-5 sm:p-6 md:col-span-8">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-(--bbp-navy)/10 px-2 py-0.5 text-xs font-bold text-(--bbp-navy)">
                                            Slide {safeIndex + 1} / {materials.length} · {activeMaterial.meeting_label}
                                        </span>
                                        {#if activeMaterial.is_final_project}
                                            <span class="rounded bg-(--bbp-gold-soft) px-2 py-0.5 text-[11px] font-semibold text-(--bbp-gold)">
                                                Proyek Akhir
                                            </span>
                                        {/if}
                                    </div>
                                    <h2 class="text-xl font-bold text-(--bbp-text)">
                                        {activeMaterial.title}
                                    </h2>
                                    <p class="text-xs text-(--bbp-muted)">
                                        Target keluaran: {activeMaterial.deliverable}
                                    </p>
                                </div>

                                {#if activeMaterial.is_completed}
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        <CheckCircle2 class="size-3.5" aria-hidden="true" />
                                        Selesai
                                    </span>
                                {:else if activeMaterial.is_unlocked}
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                        <LockOpen class="size-3" aria-hidden="true" />
                                        Terbuka
                                    </span>
                                {:else}
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <Lock class="size-3" aria-hidden="true" />
                                        Terkunci
                                    </span>
                                {/if}
                            </div>

                            {#if activeMaterial.is_unlocked}
                                {#if activeMaterial.targets.length > 0}
                                    <div>
                                        <p class="text-xs font-semibold text-(--bbp-navy)">Target Pembelajaran:</p>
                                        <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-(--bbp-text)">
                                            {#each activeMaterial.targets as target (target)}
                                                <li>{target}</li>
                                            {/each}
                                        </ul>
                                    </div>
                                {/if}

                                <div class="flex flex-wrap gap-2">
                                    {#if activeMaterial.has_material_file}
                                        <a
                                            href={`/peserta/materi/${activeMaterial.id}/download/material`}
                                            class="inline-flex h-9 items-center gap-1.5 rounded-md bg-[#0B3D91] px-3.5 text-xs font-semibold text-white hover:bg-[#082E70]"
                                        >
                                            <Download class="size-3.5" aria-hidden="true" />
                                            Unduh Materi ({activeMaterial.material_file_name})
                                        </a>
                                    {/if}
                                    {#if activeMaterial.has_assignment_file}
                                        <a
                                            href={`/peserta/materi/${activeMaterial.id}/download/assignment`}
                                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-(--bbp-blue) px-3.5 text-xs font-semibold text-(--bbp-blue) hover:bg-(--bbp-blue)/5"
                                        >
                                            <Download class="size-3.5" aria-hidden="true" />
                                            Unduh Tugas ({activeMaterial.assignment_file_name})
                                        </a>
                                    {/if}
                                </div>

                                {#if activeMaterial.has_assignment && activeMaterial.assignment_instruction}
                                    <p class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) px-3.5 py-2.5 text-xs text-(--bbp-text)">
                                        <strong>Instruksi Tugas:</strong> {activeMaterial.assignment_instruction}
                                    </p>
                                {/if}

                                {#if activeMaterial.is_final_project || activeMaterial.has_assignment}
                                    {@const isFinal = activeMaterial.is_final_project}
                                    <div class="space-y-4 border-t border-(--bbp-border) pt-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-(--bbp-navy)">
                                                {isFinal ? 'Upload Tugas Akhir' : 'Upload Tugas Pertemuan'}
                                            </h3>
                                            {#if isFinal && courseClass.final_project_brief}
                                                <p class="mt-0.5 text-xs text-(--bbp-muted)">{courseClass.final_project_brief}</p>
                                            {/if}
                                            {#if activeMaterial.requires_assignment_approval}
                                                {#if activeMaterial.assignment_status === 'submitted'}
                                                    <p class="mt-2 rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-xs font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                                                        Tugas sedang direview oleh admin, materi berikutnya terbuka jika tugas Anda sudah disetujui.
                                                    </p>
                                                {:else if activeMaterial.assignment_status === 'needs_revision'}
                                                    <p class="mt-2 rounded-lg border border-rose-300 bg-rose-50/70 px-3 py-2 text-xs font-medium text-rose-900 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-200">
                                                        Tugas perlu revisi sesuai catatan admin. Upload ulang agar materi berikutnya dapat dibuka.
                                                    </p>
                                                {:else if activeMaterial.assignment_status === 'approved'}
                                                    <p class="mt-2 rounded-lg border border-emerald-300 bg-emerald-50/70 px-3 py-2 text-xs font-medium text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200">
                                                        Tugas sudah disetujui admin. Materi berikutnya sudah terbuka.
                                                    </p>
                                                {:else}
                                                    <p class="mt-2 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-xs text-(--bbp-muted)">
                                                        Upload tugas pertemuan ini terlebih dahulu; materi berikutnya terbuka setelah tugas disetujui admin.
                                                    </p>
                                                {/if}
                                            {/if}
                                        </div>

                                        <form onsubmit={submitFinalProject} class="space-y-3">
                                            <div class="grid gap-1.5">
                                                <Label for="final_project_file">
                                                    {isFinal ? 'File Tugas Akhir' : 'File Tugas'} (PDF/ZIP/DOC/PPT/Gambar, maks. 20 MB)
                                                </Label>
                                                <input
                                                    id="final_project_file"
                                                    type="file"
                                                    accept=".pdf,.zip,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png"
                                                    required
                                                    onchange={(e) => {
                                                        finalProjectForm.final_project_file = (e.currentTarget as HTMLInputElement).files?.[0] ?? null;
                                                    }}
                                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs"
                                                />
                                                <InputError message={finalProjectForm.errors.final_project_file} />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label for="note">Catatan (Opsional)</Label>
                                                <textarea
                                                    id="note"
                                                    rows="2"
                                                    bind:value={finalProjectForm.note}
                                                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-sm"
                                                ></textarea>
                                            </div>
                                            <Button
                                                type="submit"
                                                loading={finalProjectForm.processing}
                                                loadingText="Mengunggah..."
                                                class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                                            >
                                                {isFinal ? 'Upload Tugas Akhir' : 'Upload Tugas'}
                                            </Button>
                                        </form>

                                        {#if activeSubmissions.length > 0}
                                            <div class="space-y-2 border-t border-(--bbp-border) pt-3">
                                                <p class="text-xs font-semibold text-(--bbp-navy)">Riwayat Pengumpulan</p>
                                                {#each activeSubmissions as sub (sub.id)}
                                                    {@const meta = getStatusMeta(finalProjectStatusMeta, sub.status)}
                                                    <div class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-3 text-xs space-y-1">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <a href={sub.download_url} class="inline-flex items-center gap-1.5 font-semibold text-(--bbp-blue) hover:underline">
                                                                <Download class="size-3.5" aria-hidden="true" />
                                                                {sub.file_name}
                                                            </a>
                                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {meta.className}">
                                                                {meta.label}
                                                            </span>
                                                        </div>
                                                        <p class="text-(--bbp-muted)">
                                                            Dikumpulkan: {formatDateTime(sub.created_at)}
                                                            {#if sub.score !== null && sub.score !== ''} · Nilai: <strong class="text-(--bbp-text)">{sub.score}/100</strong>{/if}
                                                        </p>
                                                        {#if sub.feedback}
                                                            <p class="text-(--bbp-text)">Feedback admin: {sub.feedback}</p>
                                                        {/if}
                                                    </div>
                                                {/each}
                                            </div>
                                        {/if}
                                    </div>
                                {/if}
                            {:else}
                                <div class="rounded-xl border border-dashed border-(--bbp-border) bg-(--bbp-bg) p-5 text-center text-sm text-(--bbp-muted)">
                                    <Lock class="mx-auto size-6 text-(--bbp-muted)" aria-hidden="true" />
                                    <p class="mt-2 font-medium text-(--bbp-text)">
                                        {#if activeMaterial.lock_reason === 'previous'}
                                            Selesaikan pertemuan sebelumnya untuk membuka materi ini.
                                        {:else}
                                            Selesaikan pendaftaran dan verifikasi pembayaran untuk membuka pertemuan ini.
                                        {/if}
                                    </p>
                                </div>
                            {/if}
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-(--bbp-border) pt-4">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={safeIndex === 0}
                                onclick={goPrev}
                                class="gap-1.5"
                            >
                                <ChevronLeft class="size-4" aria-hidden="true" />
                                Sebelumnya
                            </Button>

                            <div class="flex flex-wrap items-center gap-2">
                                {#if activeMaterial.is_unlocked && !activeMaterial.is_completed}
                                    {#if !activeMaterial.can_complete}
                                        <span class="text-xs font-medium text-(--bbp-muted)">
                                            {activeMaterial.assignment_status === 'submitted'
                                                ? 'Menunggu persetujuan tugas dari admin'
                                                : 'Upload tugas untuk lanjut ke materi berikutnya'}
                                        </span>
                                    {/if}
                                    <Button
                                        type="button"
                                        disabled={completing || !activeMaterial.can_complete}
                                        onclick={markCompleteAndNext}
                                        class="gap-1.5 bg-emerald-700 text-white hover:bg-emerald-800 disabled:opacity-50"
                                    >
                                        {#if completing}<Spinner />{/if}
                                        {nextMaterial ? 'Selesai & Lanjut' : 'Tandai Selesai'}
                                        {#if nextMaterial}<ChevronRight class="size-4" aria-hidden="true" />{/if}
                                    </Button>
                                {:else if nextMaterial && nextMaterial.is_unlocked}
                                    <Button
                                        type="button"
                                        onclick={goNext}
                                        class="gap-1.5 bg-[#0B3D91] text-white hover:bg-[#082E70]"
                                    >
                                        Berikutnya
                                        <ChevronRight class="size-4" aria-hidden="true" />
                                    </Button>
                                {/if}
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </section>
    {/if}

</div>
