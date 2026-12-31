<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Kelas & Jadwal', href: '/admin/classes' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { page, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Download from '@lucide/svelte/icons/download';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Eye from '@lucide/svelte/icons/eye';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Save from '@lucide/svelte/icons/save';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import FileActionRow from '@/components/FileActionRow.svelte';
    import FileUploadField from '@/components/admin/FileUploadField.svelte';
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
    import { showErrorToast } from '@/lib/flash-toast';

    interface MaterialRecord {
        id: string;
        meeting_label: string;
        title: string;
        targets: string[];
        deliverable: string;
        material_file_path: string | null;
        material_file_name: string | null;
        resolved_cover_url?: string | null;
        resolved_material_file_url?: string | null;
        has_assignment: boolean;
        assignment_instruction: string | null;
        assignment_file_path: string | null;
        assignment_file_name: string | null;
        resolved_assignment_file_url?: string | null;
        is_final_project: boolean;
        sort_order: number;
    }

    interface ScheduleRecord {
        id: string;
        session1_day: string;
        session1_slots: string[];
        session2_day: string;
        session2_time: string;
        is_active: boolean;
    }

    interface CourseClassRecord {
        id: string;
        slug: string;
        name: string;
        category: string;
        total_meetings: number;
        package_fee: number;
        per_meeting_fee: number;
        registration_fee: number;
        exam_fee: number;
        discount_percent: number;
        package_discount_note: string | null;
        is_recommended_package: boolean;
        quota: number;
        passing_score: string;
        has_final_project: boolean;
        final_project_brief: string | null;
        summary: string;
        resolved_cover_url?: string | null;
        resolved_cover_images?: Array<{
            disk: string;
            path: string;
            url: string | null;
        }>;
        outputs: string[];
        graduation_documents: string[];
        sort_order: number;
        is_active: boolean;
        materials: MaterialRecord[];
        schedules: ScheduleRecord[];
    }

    let {
        classes,
        materialsDisk,
    }: {
        classes: CourseClassRecord[];
        materialsDisk: string;
    } = $props();

    const errors = $derived((page.props.errors ?? {}) as Record<string, string>);
    let selectedId = $state<string>(untrack(() => classes[0]?.id ?? 'new'));
    let activeTab = $state<'info' | 'materials' | 'schedules'>('info');
    let saving = $state(false);
    let deleting = $state(false);
    let confirmOpen = $state(false);
    let pendingDelete = $state<{
        title: string;
        description: string;
        action: () => void;
    } | null>(null);

    const selectedClass = $derived(
        classes.find((c) => c.id === selectedId) ?? null,
    );

    let classCoverFiles = $state<File[]>([]);
    let classGalleryFiles = $state<File[]>([]);
    let materialCoverFiles = $state<File[]>([]);
    let materialDocFiles = $state<File[]>([]);
    let assignmentDocFiles = $state<File[]>([]);

    let form = $state({
        name: '',
        category: 'Produktivitas & Desain',
        total_meetings: 8,
        package_fee: 400000,
        per_meeting_fee: 50000,
        registration_fee: 150000,
        exam_fee: 0,
        discount_percent: 0,
        package_discount_note: '',
        is_recommended_package: false,
        quota: 20,
        passing_score: 'Nilai min. 80',
        has_final_project: false,
        final_project_brief: '',
        summary: '',
        cover_image: null as File | null,
        cover_images: [] as File[],
        outputsText: '',
        docsText: 'Sertifikat\nTranskrip Nilai\nPortofolio',
        sort_order: 0,
        is_active: true,
    });

    let editingMaterialId = $state<string | null>(null);
    let materialDialogOpen = $state(false);
    let viewClassOpen = $state(false);
    let viewMaterialOpen = $state(false);
    let viewedMaterial = $state<MaterialRecord | null>(null);

    function openViewMaterial(mat: MaterialRecord): void {
        viewedMaterial = mat;
        viewMaterialOpen = true;
    }

    function formatRupiah(amount: number): string {
        return `Rp ${amount.toLocaleString('id-ID')}`;
    }
    let newMaterial = $state({
        meeting_label: '',
        title: '',
        targetsText: '',
        deliverable: '',
        has_assignment: true,
        assignment_instruction: '',
        is_final_project: false,
        cover_image: null as File | null,
        material_file: null as File | null,
        assignment_file: null as File | null,
    });
    const editingMaterial = $derived(
        selectedClass?.materials.find((m) => m.id === editingMaterialId) ?? null,
    );

    function resetMaterialForm(): void {
        editingMaterialId = null;
        newMaterial = {
            meeting_label: '',
            title: '',
            targetsText: '',
            deliverable: '',
            has_assignment: true,
            assignment_instruction: '',
            is_final_project: false,
            cover_image: null,
            material_file: null,
            assignment_file: null,
        };
        materialCoverFiles = [];
        materialDocFiles = [];
        assignmentDocFiles = [];
    }

    function openAddMaterial(): void {
        resetMaterialForm();
        materialDialogOpen = true;
    }

    function startEditMaterial(mat: MaterialRecord): void {
        editingMaterialId = mat.id;
        newMaterial = {
            meeting_label: mat.meeting_label,
            title: mat.title,
            targetsText: (mat.targets ?? []).join('\n'),
            deliverable: mat.deliverable,
            has_assignment: mat.has_assignment,
            assignment_instruction: mat.assignment_instruction ?? '',
            is_final_project: mat.is_final_project,
            cover_image: null,
            material_file: null,
            assignment_file: null,
        };
        materialCoverFiles = [];
        materialDocFiles = [];
        assignmentDocFiles = [];
        materialDialogOpen = true;
    }

    let newSchedule = $state({
        session1_day: 'Senin',
        slotsText: '09.00 - 11.00\n13.00 - 15.00\n15.30 - 17.30',
        session2_day: 'Sabtu',
        session2_time: '07.00 - 08.30',
        is_active: true,
    });

    function loadClassIntoForm(cls: CourseClassRecord | null): void {
        if (!cls) {
            form = {
                name: '',
                category: 'Produktivitas & Desain',
                total_meetings: 8,
                package_fee: 400000,
                per_meeting_fee: 50000,
                registration_fee: 150000,
                exam_fee: 0,
                discount_percent: 0,
                package_discount_note: '',
                is_recommended_package: false,
                quota: 20,
                passing_score: 'Nilai min. 80',
                has_final_project: false,
                final_project_brief: '',
                summary: '',
                cover_image: null,
                cover_images: [],
                outputsText: '',
                docsText: 'Sertifikat\nTranskrip Nilai\nPortofolio',
                sort_order: classes.length,
                is_active: true,
            };
            return;
        }

        form = {
            name: cls.name,
            category: cls.category,
            total_meetings: cls.total_meetings,
            package_fee: cls.package_fee,
            per_meeting_fee: cls.per_meeting_fee,
            registration_fee: cls.registration_fee,
            exam_fee: cls.exam_fee ?? 0,
            discount_percent: cls.discount_percent ?? 0,
            package_discount_note: cls.package_discount_note ?? '',
            is_recommended_package: cls.is_recommended_package,
            quota: cls.quota,
            passing_score: cls.passing_score,
            has_final_project: cls.has_final_project,
            final_project_brief: cls.final_project_brief ?? '',
            summary: cls.summary,
            cover_image: null,
            cover_images: [],
            outputsText: (cls.outputs ?? []).join('\n'),
            docsText: (cls.graduation_documents ?? []).join('\n'),
            sort_order: cls.sort_order,
            is_active: cls.is_active,
        };
    }

    $effect(() => {
        loadClassIntoForm(selectedClass);
        resetMaterialForm();
    });

    function saveClass(): void {
        saving = true;
        const payload = {
            name: form.name,
            category: form.category,
            total_meetings: Number(form.total_meetings),
            package_fee: Number(form.package_fee),
            per_meeting_fee: Number(form.per_meeting_fee),
            registration_fee: Number(form.registration_fee),
            exam_fee: Number(form.exam_fee),
            discount_percent: Number(form.discount_percent),
            package_discount_note: form.package_discount_note || null,
            is_recommended_package: form.is_recommended_package,
            quota: Number(form.quota),
            passing_score: form.passing_score,
            has_final_project: form.has_final_project,
            final_project_brief: form.final_project_brief || null,
            summary: form.summary,
            ...(form.cover_image ? { cover_image: form.cover_image } : {}),
            ...(form.cover_images.length > 0 ? { cover_images: form.cover_images } : {}),
            outputs: form.outputsText.split('\n').map((s) => s.trim()).filter(Boolean),
            graduation_documents: form.docsText.split('\n').map((s) => s.trim()).filter(Boolean),
            sort_order: Number(form.sort_order),
            is_active: form.is_active,
        };

        if (selectedClass) {
            router.post(
                `/admin/classes/${selectedClass.id}`,
                { ...payload, _method: 'put' },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: () => {
                        form.cover_image = null;
                        classCoverFiles = [];
                    },
                    onError: (errors) => showErrorToast(errors),
                    onFinish: () => (saving = false),
                },
            );
        } else {
            router.post('/admin/classes', payload, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    form.cover_image = null;
                    classCoverFiles = [];
                    selectedId = classes[0]?.id ?? 'new';
                },
                onError: (errors) => showErrorToast(errors),
                onFinish: () => (saving = false),
            });
        }
    }

    function requestDeleteClass(): void {
        if (!selectedClass) return;
        const target = selectedClass;
        pendingDelete = {
            title: 'Hapus Kelas',
            description: `Kelas "${target.name}" akan dihapus.`,
            action: () => {
                deleting = true;
                router.delete(`/admin/classes/${target.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
                        selectedId = classes[0]?.id ?? 'new';
                    },
                    onError: (errors) => showErrorToast(errors, 'Gagal menghapus kelas.'),
                    onFinish: () => {
                        deleting = false;
                    },
                });
            },
        };
        confirmOpen = true;
    }

    function saveMaterial(): void {
        if (!selectedClass) return;
        saving = true;
        const payload = {
            meeting_label: newMaterial.meeting_label,
            title: newMaterial.title,
            targets: newMaterial.targetsText.split('\n').map((s) => s.trim()).filter(Boolean),
            deliverable: newMaterial.deliverable
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean)
                .join('\n'),
            has_assignment: newMaterial.has_assignment,
            assignment_instruction: newMaterial.assignment_instruction || null,
            is_final_project: newMaterial.is_final_project,
            ...(newMaterial.cover_image ? { cover_image: newMaterial.cover_image } : {}),
            ...(newMaterial.material_file ? { material_file: newMaterial.material_file } : {}),
            ...(newMaterial.assignment_file ? { assignment_file: newMaterial.assignment_file } : {}),
        };

        if (editingMaterialId) {
            router.post(
                `/admin/materials/${editingMaterialId}`,
                { ...payload, _method: 'put' },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: () => {
                        resetMaterialForm();
                        materialDialogOpen = false;
                    },
                    onError: (errors) => showErrorToast(errors),
                    onFinish: () => (saving = false),
                },
            );
        } else {
            router.post(`/admin/classes/${selectedClass.id}/materials`, payload, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    resetMaterialForm();
                    materialDialogOpen = false;
                },
                onError: (errors) => showErrorToast(errors),
                onFinish: () => (saving = false),
            });
        }
    }

    function requestDeleteMaterial(mat: MaterialRecord): void {
        pendingDelete = {
            title: 'Hapus Materi',
            description: `Materi "${mat.title}" (${mat.meeting_label}) akan dihapus.`,
            action: () => {
                deleting = true;
                router.delete(`/admin/materials/${mat.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
                        if (editingMaterialId === mat.id) {
                            resetMaterialForm();
                        }
                    },
                    onError: (errors) => showErrorToast(errors, 'Gagal menghapus materi.'),
                    onFinish: () => {
                        deleting = false;
                    },
                });
            },
        };
        confirmOpen = true;
    }

    let previewOpen = $state(false);
    let previewFile = $state<{
        label: string;
        name: string;
        url: string | null;
        downloadUrl: string | null;
    } | null>(null);

    function isImageFile(name: string): boolean {
        return /\.(jpe?g|png|webp|gif|svg)$/i.test(name);
    }

    function isPdfFile(name: string): boolean {
        return /\.pdf$/i.test(name);
    }

    function openFilePreview(
        label: string,
        name: string,
        url: string | null | undefined,
        downloadUrl: string | null = null,
    ): void {
        previewFile = { label, name, url: url ?? null, downloadUrl };
        previewOpen = true;
    }

    function deleteClassCoverImage(cls: CourseClassRecord, path: string): void {
        pendingDelete = {
            title: 'Hapus cover slider?',
            description: 'Gambar ini akan dihapus dari slider cover kelas dan penyimpanan.',
            action: () => {
                deleting = true;
                router.delete(`/admin/classes/${cls.id}/cover-images`, {
                    data: { path },
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
                    },
                    onError: (errors) => showErrorToast(errors, 'Gagal menghapus cover slider.'),
                    onFinish: () => {
                        deleting = false;
                    },
                });
            },
        };
        confirmOpen = true;
    }

    function deleteMaterialFile(mat: MaterialRecord, type: 'cover' | 'material' | 'assignment', label: string): void {
        pendingDelete = {
            title: `Hapus ${label}?`,
            description: `${label} akan dihapus dari penyimpanan dan tidak lagi tersedia untuk peserta.`,
            action: () => {
                deleting = true;
                router.delete(`/admin/materials/${mat.id}/files/${type}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
                    },
                    onError: (errors) => showErrorToast(errors, `Gagal menghapus ${label.toLowerCase()}.`),
                    onFinish: () => {
                        deleting = false;
                    },
                });
            },
        };
        confirmOpen = true;
    }

    function addSchedule(): void {
        if (!selectedClass) return;
        saving = true;
        router.post(
            `/admin/classes/${selectedClass.id}/schedules`,
            {
                session1_day: newSchedule.session1_day,
                session1_slots: newSchedule.slotsText.split('\n').map((s) => s.trim()).filter(Boolean),
                session2_day: newSchedule.session2_day,
                session2_time: newSchedule.session2_time,
                is_active: newSchedule.is_active,
            },
            {
                preserveScroll: true,
                onError: (errors) => showErrorToast(errors),
                onFinish: () => (saving = false),
            },
        );
    }

    function requestDeleteSchedule(sch: ScheduleRecord): void {
        pendingDelete = {
            title: 'Hapus Jadwal Ini?',
            description: `Jadwal Pertemuan 1 (${sch.session1_day}) & Pertemuan 2 (${sch.session2_day}) akan dihapus permanen.`,
            action: () => {
                deleting = true;
                router.delete(`/admin/schedules/${sch.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
                    },
                    onError: (errors) => showErrorToast(errors, 'Gagal menghapus jadwal.'),
                    onFinish: () => {
                        deleting = false;
                    },
                });
            },
        };
        confirmOpen = true;
    }
</script>

<AppHead title="Kelola Kelas, Materi & Jadwal" />

<div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Kelas, Materi &amp; Jadwal</h1>
            <p class="text-sm text-muted-foreground">
                Kelola master kelas, investasi belajar, proyek akhir, upload modul/tugas, dan jadwal reguler.
            </p>
        </div>
        <Button
            type="button"
            variant="outline"
            onclick={() => {
                selectedId = 'new';
                activeTab = 'info';
            }}
        >
            <Plus class="mr-1.5 size-4" /> Tambah Kelas Baru
        </Button>
    </div>

    {#if page.props.flash?.success}
        <div class="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm font-medium text-green-700 dark:text-green-300">
            {page.props.flash.success}
        </div>
    {/if}

    <div class="grid gap-6 lg:grid-cols-12">
        <aside class="space-y-2 lg:col-span-3">
            {#each classes as cls (cls.id)}
                {@const isIncomplete = cls.materials.length < cls.total_meetings}
                <button
                    type="button"
                    onclick={() => {
                        selectedId = cls.id;
                    }}
                    class="flex w-full cursor-pointer flex-col rounded-lg border p-3 text-left transition-colors {selectedId === cls.id
                        ? 'border-primary bg-primary/5'
                        : isIncomplete
                          ? 'border-amber-300 bg-amber-50/40 hover:bg-amber-50/70 dark:border-amber-800 dark:bg-amber-950/20 dark:hover:bg-amber-950/35'
                          : 'border-border bg-card hover:bg-accent/50'}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold">{cls.name}</span>
                        <span class="text-xs text-muted-foreground">{cls.total_meetings}x</span>
                    </div>
                    <span class="mt-1 text-xs text-muted-foreground">
                        Kuota {cls.quota} | {cls.materials.length} materi
                    </span>
                    {#if cls.has_final_project}
                        <span class="mt-1.5 inline-flex w-fit items-center rounded bg-blue-500/15 px-2 py-0.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300">
                            Proyek Akhir
                        </span>
                    {/if}
                    {#if isIncomplete}
                        <span class="mt-2 inline-flex items-start gap-1.5 rounded-md bg-amber-100/80 px-2 py-1 text-[11px] font-medium text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                            <AlertTriangle class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                            <span>Materi/tugas belum lengkap ({cls.materials.length}/{cls.total_meetings})</span>
                        </span>
                    {/if}
                </button>
            {/each}
        </aside>

        <div class="rounded-xl border bg-card p-5 lg:col-span-9">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant={activeTab === 'info' ? 'default' : 'outline'}
                        onclick={() => (activeTab = 'info')}
                    >
                        Info &amp; Investasi Kelas
                    </Button>
                    {#if selectedClass}
                        <Button
                            type="button"
                            size="sm"
                            variant={activeTab === 'materials' ? 'default' : 'outline'}
                            onclick={() => (activeTab = 'materials')}
                        >
                            <BookOpen class="mr-1.5 size-4" />
                            Materi &amp; Tugas ({selectedClass.materials.length})
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={activeTab === 'schedules' ? 'default' : 'outline'}
                            onclick={() => (activeTab = 'schedules')}
                        >
                            <CalendarDays class="mr-1.5 size-4" />
                            Jadwal ({selectedClass.schedules.length})
                        </Button>
                    {/if}
                </div>

                {#if selectedClass}
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => (viewClassOpen = true)}
                        >
                            <Eye class="mr-1.5 size-4" /> Lihat Kelas
                        </Button>
                        <Button type="button" variant="destructive" size="sm" onclick={requestDeleteClass}>
                            <Trash2 class="mr-1.5 size-4" /> Hapus Kelas
                        </Button>
                    </div>
                {/if}
            </div>

            {#if activeTab === 'info'}
                <div class="mt-5 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Nama Kelas</Label>
                            <Input bind:value={form.name} placeholder="Office" />
                            <InputError message={errors.name} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Kategori</Label>
                            <Input bind:value={form.category} />
                            <InputError message={errors.category} />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-4">
                        <div class="grid gap-1.5">
                            <Label>Jumlah Pertemuan</Label>
                            <Input type="number" bind:value={form.total_meetings} />
                            <InputError message={errors.total_meetings} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Investasi Belajar (Rp)</Label>
                            <Input type="number" bind:value={form.package_fee} />
                            <InputError message={errors.package_fee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Investasi / Pertemuan (Rp)</Label>
                            <Input type="number" bind:value={form.per_meeting_fee} />
                            <InputError message={errors.per_meeting_fee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Investasi Pendaftaran (Rp)</Label>
                            <Input type="number" bind:value={form.registration_fee} />
                            <InputError message={errors.registration_fee} />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label>Investasi Ujian (Rp)</Label>
                            <Input type="number" min="0" bind:value={form.exam_fee} />
                            <InputError message={errors.exam_fee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Diskon (%)</Label>
                            <Input type="number" min="0" max="100" bind:value={form.discount_percent} />
                            <InputError message={errors.discount_percent} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Total setelah Diskon (Rp)</Label>
                            <div class="flex h-9 items-center rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 text-sm font-bold text-(--bbp-navy)">
                                {formatRupiah(
                                    Math.max(
                                        0,
                                        Math.round(
                                            (Number(form.package_fee) + Number(form.registration_fee) + Number(form.exam_fee)) *
                                                (1 - Number(form.discount_percent) / 100),
                                        ),
                                    ),
                                )}
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label>Kuota Peserta</Label>
                            <Input type="number" bind:value={form.quota} />
                            <InputError message={errors.quota} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Standar Lulus</Label>
                            <Input bind:value={form.passing_score} />
                            <InputError message={errors.passing_score} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Urutan Tampil</Label>
                            <Input type="number" bind:value={form.sort_order} />
                            <InputError message={errors.sort_order} />
                        </div>
                    </div>

                    <div class="hidden gap-1.5">
                        <Label>Catatan Rekomendasi Diskon Paket</Label>
                        <Input bind:value={form.package_discount_note} />
                        <InputError message={errors.package_discount_note} />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Ringkasan Kelas</Label>
                        <Input bind:value={form.summary} />
                        <InputError message={errors.summary} />
                    </div>

                    <FileUploadField
                        label="Cover Kelas Utama (rasio 1055:1491 / A4)"
                        hint="JPG, PNG, atau WebP · Maks. 1 MB · Otomatis dikompres ke WebP"
                        accept=".jpg,.jpeg,.png,.webp"
                        maxSizeMb={1}
                        previewAspectClass="aspect-1055/1491"
                        existingUrl={selectedClass?.resolved_cover_url ?? null}
                        error={errors.cover_image}
                        bind:files={classCoverFiles}
                        onchange={(selected) => {
                            form.cover_image = selected[0] ?? null;
                        }}
                    />

                    <div class="space-y-3 rounded-lg border bg-background p-4">
                        <FileUploadField
                            label="Cover Slider Tambahan (opsional, multi upload)"
                            hint="Bisa pilih lebih dari 1 file sekaligus (maks. 2 file per upload · JPG/PNG/WebP · maks. 1 MB/file)"
                            accept=".jpg,.jpeg,.png,.webp"
                            multiple={true}
                            maxFiles={2}
                            maxSizeMb={1}
                            previewAspectClass="aspect-1055/1491"
                            error={errors.cover_images}
                            bind:files={classGalleryFiles}
                            onchange={(selected) => {
                                form.cover_images = selected;
                            }}
                        />

                        {#if selectedClass?.resolved_cover_images && selectedClass.resolved_cover_images.length > 0}
                            <div class="grid grid-cols-2 gap-3 pt-1 sm:grid-cols-4">
                                {#each selectedClass.resolved_cover_images as img, idx (img.path)}
                                    <div class="overflow-hidden rounded-lg border bg-(--bbp-surface)">
                                        <div class="aspect-1055/1491 w-full bg-[#072963]">
                                            {#if img.url}
                                                <img
                                                    src={img.url}
                                                    alt={`Slider ${idx + 1}`}
                                                    class="h-full w-full object-contain"
                                                />
                                            {/if}
                                        </div>
                                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 text-[11px]">
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openFilePreview(
                                                        'Cover Slider',
                                                        `${selectedClass.name} #${idx + 1}`,
                                                        img.url,
                                                    )}
                                                class="inline-flex cursor-pointer items-center gap-1 font-semibold text-(--bbp-blue) hover:underline"
                                            >
                                                <Eye class="size-3" aria-hidden="true" />
                                                Lihat
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() => deleteClassCoverImage(selectedClass, img.path)}
                                                class="inline-flex cursor-pointer items-center gap-1 font-semibold text-rose-600 hover:underline"
                                            >
                                                <Trash2 class="size-3" aria-hidden="true" />
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                {/each}
                            </div>
                        {/if}
                    </div>

                    <div class="flex flex-wrap gap-6 py-1">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.is_recommended_package} class="size-4" />
                            Rekomendasi Paket (Featured)
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.has_final_project} class="size-4" />
                            <span>Memiliki Proyek Akhir</span>
                            {#if form.has_final_project}
                                <span class="rounded bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300">
                                    Proyek Akhir
                                </span>
                            {/if}
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.is_active} class="size-4" />
                            Kelas Aktif di Landing
                        </label>
                    </div>

                    {#if form.has_final_project}
                        <div class="grid gap-1.5">
                            <Label>Brief Proyek Akhir</Label>
                            <textarea
                                bind:value={form.final_project_brief}
                                rows="2"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                            <InputError message={errors.final_project_brief} />
                        </div>
                    {/if}

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Output Belajar (1 baris per poin)</Label>
                            <textarea
                                bind:value={form.outputsText}
                                rows="4"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                            <InputError message={errors.outputs ?? errors['outputs.0']} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Dokumen Kelulusan (1 baris per dokumen)</Label>
                            <textarea
                                bind:value={form.docsText}
                                rows="4"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                            <InputError message={errors.graduation_documents ?? errors['graduation_documents.0']} />
                        </div>
                    </div>

                    <div class="flex justify-end border-t pt-4">
                        <Button
                            type="button"
                            onclick={saveClass}
                            loading={saving}
                            loadingText={selectedClass ? 'Menyimpan...' : 'Membuat kelas...'}
                        >
                            <Save class="mr-1.5 size-4" />
                            {selectedClass ? 'Simpan Perubahan Kelas' : 'Buat Kelas'}
                        </Button>
                    </div>
                </div>
            {:else if activeTab === 'materials' && selectedClass}
                <div class="mt-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-muted-foreground">
                            {selectedClass.materials.length} / {selectedClass.total_meetings} pertemuan terdaftar
                        </p>
                        <Button type="button" size="sm" onclick={openAddMaterial}>
                            <Plus class="mr-1.5 size-4" /> Tambah Materi
                        </Button>
                    </div>

                    <div class="space-y-3">
                        {#each selectedClass.materials as mat (mat.id)}
                            <div
                                class="flex flex-col justify-between gap-3 rounded-lg border p-4 transition-colors sm:flex-row sm:items-start {editingMaterialId === mat.id
                                    ? 'border-primary bg-primary/5'
                                    : ''}"
                            >
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                    {#if mat.resolved_cover_url}
                                        <img
                                            src={mat.resolved_cover_url}
                                            alt={`Cover ${mat.title}`}
                                            class="aspect-1055/1491 w-20 shrink-0 rounded-md border bg-slate-900 object-contain"
                                        />
                                    {/if}
                                    <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">
                                            {mat.meeting_label}
                                        </span>
                                        <h3 class="text-sm font-bold">{mat.title}</h3>
                                        {#if mat.has_assignment}
                                            <span class="rounded bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300">
                                                Ada Tugas Praktik
                                            </span>
                                        {/if}
                                        {#if mat.is_final_project}
                                            <span class="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                                                Proyek Akhir
                                            </span>
                                        {/if}
                                    </div>
                                    <p class="text-xs text-muted-foreground">Hasil karya: {mat.deliverable}</p>
                                    {#if mat.material_file_path || mat.assignment_file_path}
                                        <div class="space-y-1.5 pt-1">
                                            {#if mat.material_file_path}
                                                <FileActionRow
                                                    fileName={mat.material_file_name ?? 'Modul'}
                                                    label="Modul"
                                                    downloadUrl={`/admin/materials/${mat.id}/download/material`}
                                                    onpreview={() =>
                                                        openFilePreview(
                                                            'File Modul',
                                                            mat.material_file_name ?? 'Modul',
                                                            mat.resolved_material_file_url,
                                                            `/admin/materials/${mat.id}/download/material`,
                                                        )}
                                                />
                                            {/if}
                                            {#if mat.assignment_file_path}
                                                <FileActionRow
                                                    fileName={mat.assignment_file_name ?? 'Tugas'}
                                                    label="Tugas"
                                                    downloadUrl={`/admin/materials/${mat.id}/download/assignment`}
                                                    onpreview={() =>
                                                        openFilePreview(
                                                            'File Lampiran Tugas',
                                                            mat.assignment_file_name ?? 'Tugas',
                                                            mat.resolved_assignment_file_url,
                                                            `/admin/materials/${mat.id}/download/assignment`,
                                                        )}
                                                />
                                            {/if}
                                        </div>
                                    {/if}
                                </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Lihat ${mat.title}`}
                                        onclick={() => openViewMaterial(mat)}
                                    >
                                        <Eye class="size-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Edit ${mat.title}`}
                                        onclick={() => startEditMaterial(mat)}
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Hapus ${mat.title}`}
                                        onclick={() => requestDeleteMaterial(mat)}
                                    >
                                        <Trash2 class="size-4 text-destructive" />
                                    </Button>
                                </div>
                            </div>
                        {/each}
                    </div>
                </div>
            {:else if activeTab === 'schedules' && selectedClass}
                <div class="mt-5 space-y-6">
                    <div class="space-y-3">
                        {#each selectedClass.schedules as sch (sch.id)}
                            <div class="flex items-center justify-between gap-4 rounded-lg border p-4">
                                <div class="text-sm">
                                    <p class="font-bold">
                                        Pertemuan 1: {sch.session1_day} ({sch.session1_slots.join(', ')})
                                    </p>
                                    <p class="mt-1 text-muted-foreground">
                                        Pertemuan 2: {sch.session2_day} {sch.session2_time}
                                    </p>
                                </div>
                                <Button type="button" variant="ghost" size="icon" onclick={() => requestDeleteSchedule(sch)}>
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        {/each}
                    </div>

                    <div class="space-y-4 rounded-lg border bg-muted/30 p-4">
                        <h3 class="text-sm font-bold">Tambah Jadwal Baru</h3>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="grid gap-1">
                                <Label>Hari Pertemuan ke-1</Label>
                                <Input bind:value={newSchedule.session1_day} />
                                <InputError message={errors.session1_day} />
                            </div>
                            <div class="grid gap-1">
                                <Label>Hari Pertemuan ke-2</Label>
                                <Input bind:value={newSchedule.session2_day} />
                                <InputError message={errors.session2_day} />
                            </div>
                            <div class="grid gap-1">
                                <Label>Jam Pertemuan ke-2</Label>
                                <Input bind:value={newSchedule.session2_time} />
                                <InputError message={errors.session2_time} />
                            </div>
                        </div>
                        <div class="grid gap-1">
                            <Label>Pilihan Jam Pertemuan ke-1 (1 baris per sesi)</Label>
                            <textarea
                                bind:value={newSchedule.slotsText}
                                rows="3"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                            <InputError message={errors.session1_slots ?? errors['session1_slots.0']} />
                        </div>
                        <Button
                            type="button"
                            onclick={addSchedule}
                            loading={saving}
                            loadingText="Menyimpan jadwal..."
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah Jadwal
                        </Button>
                    </div>
                </div>
            {/if}
        </div>
    </div>
</div>

<Dialog bind:open={viewClassOpen}>
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        {#if selectedClass}
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">
                        {selectedClass.category}
                    </span>
                    <span
                        class="rounded px-2 py-0.5 text-xs font-semibold {selectedClass.is_active
                            ? 'bg-green-500/15 text-green-700 dark:text-green-300'
                            : 'bg-muted text-muted-foreground'}"
                    >
                        {selectedClass.is_active ? 'Aktif' : 'Nonaktif'}
                    </span>
                    {#if selectedClass.is_recommended_package}
                        <span class="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                            Rekomendasi
                        </span>
                    {/if}
                    {#if selectedClass.has_final_project}
                        <span class="rounded bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300">
                            Proyek Akhir
                        </span>
                    {/if}
                </div>
                <DialogTitle class="text-xl font-bold">{selectedClass.name}</DialogTitle>
                <DialogDescription class="text-sm text-muted-foreground">
                    {selectedClass.summary}
                </DialogDescription>
            </div>

            <div class="mt-2 grid gap-5 sm:grid-cols-12">
                {#if selectedClass.resolved_cover_url}
                    <div class="sm:col-span-4">
                        <img
                            src={selectedClass.resolved_cover_url}
                            alt={`Cover ${selectedClass.name}`}
                            class="aspect-1055/1491 w-full rounded-lg border bg-slate-900 object-contain"
                        />
                    </div>
                {/if}
                <div class="{selectedClass.resolved_cover_url ? 'sm:col-span-8' : 'sm:col-span-12'} space-y-4">
                    <div class="grid grid-cols-2 gap-3 rounded-lg border bg-muted/30 p-3 text-sm">
                        <div>
                            <p class="text-xs text-muted-foreground">Total Pertemuan</p>
                            <p class="font-semibold">{selectedClass.total_meetings}x pertemuan</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Kuota</p>
                            <p class="font-semibold">{selectedClass.quota} peserta</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Investasi Belajar</p>
                            <p class="font-semibold">{formatRupiah(selectedClass.package_fee)}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Per Pertemuan</p>
                            <p class="font-semibold">{formatRupiah(selectedClass.per_meeting_fee)}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Investasi Pendaftaran</p>
                            <p class="font-semibold">{formatRupiah(selectedClass.registration_fee)}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Investasi Ujian</p>
                            <p class="font-semibold">{formatRupiah(selectedClass.exam_fee ?? 0)}</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Diskon</p>
                            <p class="font-semibold">{selectedClass.discount_percent ?? 0}%</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Total setelah Diskon</p>
                            <p class="font-bold text-(--bbp-navy)">
                                {formatRupiah(
                                    Math.max(
                                        0,
                                        Math.round(
                                            ((selectedClass.package_fee ?? 0) + (selectedClass.registration_fee ?? 0) + (selectedClass.exam_fee ?? 0)) *
                                                (1 - (selectedClass.discount_percent ?? 0) / 100),
                                        ),
                                    ),
                                )}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Standar Lulus</p>
                            <p class="font-semibold">{selectedClass.passing_score}</p>
                        </div>
                    </div>

                    {#if selectedClass.package_discount_note}
                        <p class="text-xs text-muted-foreground">
                            Catatan diskon: <span class="font-medium text-foreground">{selectedClass.package_discount_note}</span>
                        </p>
                    {/if}

                    {#if selectedClass.outputs.length > 0}
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Output / Hasil Belajar
                            </h4>
                            <ul class="mt-1.5 list-disc space-y-1 pl-4 text-sm">
                                {#each selectedClass.outputs as item (item)}
                                    <li>{item}</li>
                                {/each}
                            </ul>
                        </div>
                    {/if}

                    {#if selectedClass.graduation_documents.length > 0}
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Dokumen Kelulusan
                            </h4>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                {#each selectedClass.graduation_documents as doc (doc)}
                                    <span class="rounded-md border bg-background px-2 py-0.5 text-xs font-medium">
                                        {doc}
                                    </span>
                                {/each}
                            </div>
                        </div>
                    {/if}

                    {#if selectedClass.has_final_project && selectedClass.final_project_brief}
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Brief Proyek Akhir
                            </h4>
                            <p class="mt-1 text-sm text-muted-foreground">{selectedClass.final_project_brief}</p>
                        </div>
                    {/if}

                    <div class="flex flex-wrap gap-4 border-t pt-3 text-xs text-muted-foreground">
                        <span>{selectedClass.materials.length} materi &amp; tugas</span>
                        <span>{selectedClass.schedules.length} jadwal reguler</span>
                    </div>
                </div>
            </div>

            <DialogFooter class="mt-2 gap-2 sm:justify-between">
                <Button variant="outline" asChild>
                    {#snippet children(props)}
                        <a
                            {...props}
                            href={`/kelas/${selectedClass.slug}`}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <ExternalLink class="mr-1.5 size-4" /> Buka Halaman Publik
                        </a>
                    {/snippet}
                </Button>
                <Button type="button" onclick={() => (viewClassOpen = false)}>Tutup</Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={viewMaterialOpen}>
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        {#if viewedMaterial}
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">
                        {viewedMaterial.meeting_label}
                    </span>
                    {#if viewedMaterial.has_assignment}
                        <span class="rounded bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300">
                            Ada Tugas Praktik
                        </span>
                    {/if}
                    {#if viewedMaterial.is_final_project}
                        <span class="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                            Proyek Akhir
                        </span>
                    {/if}
                </div>
                <DialogTitle class="text-xl font-bold">{viewedMaterial.title}</DialogTitle>
                <DialogDescription class="text-sm text-muted-foreground">
                    Hasil karya: {viewedMaterial.deliverable}
                </DialogDescription>
            </div>

            <div class="mt-2 grid gap-5 sm:grid-cols-12">
                {#if viewedMaterial.resolved_cover_url}
                    <div class="sm:col-span-4">
                        <img
                            src={viewedMaterial.resolved_cover_url}
                            alt={`Cover ${viewedMaterial.title}`}
                            class="aspect-1055/1491 w-full rounded-lg border bg-slate-900 object-contain"
                        />
                    </div>
                {/if}
                <div class="{viewedMaterial.resolved_cover_url ? 'sm:col-span-8' : 'sm:col-span-12'} space-y-4">
                    {#if viewedMaterial.targets.length > 0}
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Target Pencapaian
                            </h4>
                            <ul class="mt-1.5 list-disc space-y-1 pl-4 text-sm">
                                {#each viewedMaterial.targets as target (target)}
                                    <li>{target}</li>
                                {/each}
                            </ul>
                        </div>
                    {/if}

                    {#if viewedMaterial.has_assignment && viewedMaterial.assignment_instruction}
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Instruksi Tugas
                            </h4>
                            <p class="mt-1 whitespace-pre-line text-sm text-muted-foreground">
                                {viewedMaterial.assignment_instruction}
                            </p>
                        </div>
                    {/if}

                    {#if viewedMaterial.material_file_path || viewedMaterial.assignment_file_path}
                        <div class="space-y-2 border-t pt-3">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Berkas Lampiran
                            </h4>
                            <div class="space-y-2">
                                {#if viewedMaterial.material_file_path}
                                    <FileActionRow
                                        fileName={viewedMaterial.material_file_name ?? 'Modul'}
                                        label="Modul"
                                        downloadUrl={`/admin/materials/${viewedMaterial.id}/download/material`}
                                        onpreview={() => {
                                            if (!viewedMaterial) return;
                                            openFilePreview(
                                                'File Modul',
                                                viewedMaterial.material_file_name ?? 'Modul',
                                                viewedMaterial.resolved_material_file_url,
                                                `/admin/materials/${viewedMaterial.id}/download/material`,
                                            );
                                        }}
                                    />
                                {/if}
                                {#if viewedMaterial.assignment_file_path}
                                    <FileActionRow
                                        fileName={viewedMaterial.assignment_file_name ?? 'Tugas'}
                                        label="Tugas"
                                        downloadUrl={`/admin/materials/${viewedMaterial.id}/download/assignment`}
                                        onpreview={() => {
                                            if (!viewedMaterial) return;
                                            openFilePreview(
                                                'File Lampiran Tugas',
                                                viewedMaterial.assignment_file_name ?? 'Tugas',
                                                viewedMaterial.resolved_assignment_file_url,
                                                `/admin/materials/${viewedMaterial.id}/download/assignment`,
                                            );
                                        }}
                                    />
                                {/if}
                            </div>
                        </div>
                    {/if}
                </div>
            </div>

            <DialogFooter class="mt-2 gap-2 sm:justify-between">
                <Button
                    type="button"
                    variant="outline"
                    onclick={() => {
                        if (!viewedMaterial) return;
                        const target = viewedMaterial;
                        viewMaterialOpen = false;
                        startEditMaterial(target);
                    }}
                >
                    <Pencil class="mr-1.5 size-4" /> Edit Materi
                </Button>
                <Button type="button" onclick={() => (viewMaterialOpen = false)}>Tutup</Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={materialDialogOpen}>
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <DialogTitle>
            {editingMaterial
                ? `Edit Materi: ${editingMaterial.title}`
                : 'Tambah Materi & Upload Modul/Tugas'}
        </DialogTitle>
        <DialogDescription>
            {selectedClass
                ? `Kelas ${selectedClass.name} — lengkapi rincian pertemuan, target, hasil karya, dan berkas modul/tugas.`
                : 'Lengkapi rincian materi dan berkas modul/tugas.'}
        </DialogDescription>

        <div class="space-y-4 pt-2">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-1">
                    <Label>Label Pertemuan</Label>
                    <Input bind:value={newMaterial.meeting_label} placeholder="Pertemuan 1 - 2" />
                    <InputError message={errors.meeting_label} />
                </div>
                <div class="grid gap-1">
                    <Label>Nama Materi</Label>
                    <Input bind:value={newMaterial.title} placeholder="Judul materi" />
                    <InputError message={errors.title} />
                </div>
            </div>
            <div class="grid gap-1">
                <Label>Target Pencapaian (1 baris per poin)</Label>
                <textarea
                    bind:value={newMaterial.targetsText}
                    rows="3"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                ></textarea>
                <InputError message={errors.targets ?? errors['targets.0']} />
            </div>
            <div class="grid gap-1">
                <Label>Hasil Karya (1 baris per poin)</Label>
                <textarea
                    bind:value={newMaterial.deliverable}
                    rows="3"
                    placeholder="Contoh: 3 surat resmi&#10;Sertifikat kegiatan"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                ></textarea>
                <InputError message={errors.deliverable} />
            </div>
            <div class="flex flex-wrap gap-6">
                <label class="flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" bind:checked={newMaterial.has_assignment} class="size-4" />
                    <span>Ada Tugas Praktik</span>
                    {#if newMaterial.has_assignment}
                        <span class="rounded bg-blue-500/15 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:text-blue-300">
                            Tugas Praktik
                        </span>
                    {/if}
                </label>
                <label class="flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" bind:checked={newMaterial.is_final_project} class="size-4" />
                    <span>Bagian Proyek Akhir</span>
                    {#if newMaterial.is_final_project}
                        <span class="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                            Proyek Akhir
                        </span>
                    {/if}
                </label>
            </div>
            {#if newMaterial.has_assignment}
                <div class="grid gap-1">
                    <Label>Instruksi Tugas</Label>
                    <textarea
                        bind:value={newMaterial.assignment_instruction}
                        rows="2"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    ></textarea>
                    <InputError message={errors.assignment_instruction} />
                </div>
            {/if}
            <div class="space-y-4">
                <div class="space-y-3 rounded-lg border bg-background p-4">
                    {#if editingMaterial?.resolved_cover_url}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-3 py-2 text-xs">
                            <span class="truncate font-medium text-(--bbp-text)">
                                Cover materi terpasang
                            </span>
                            <div class="flex shrink-0 items-center gap-3">
                                <button
                                    type="button"
                                    onclick={() =>
                                        openFilePreview(
                                            'Cover Materi',
                                            editingMaterial.title,
                                            editingMaterial.resolved_cover_url,
                                        )}
                                    class="inline-flex cursor-pointer items-center gap-1 font-semibold text-(--bbp-blue) hover:underline"
                                >
                                    <Eye class="size-3.5" aria-hidden="true" />
                                    Lihat
                                </button>
                                <button
                                    type="button"
                                    onclick={() => deleteMaterialFile(editingMaterial, 'cover', 'Cover materi')}
                                    class="inline-flex cursor-pointer items-center gap-1 font-semibold text-rose-600 hover:underline"
                                >
                                    <Trash2 class="size-3.5" aria-hidden="true" />
                                    Hapus
                                </button>
                            </div>
                        </div>
                    {/if}
                    <FileUploadField
                        label="Cover Materi (opsional)"
                        hint="JPG/PNG/WebP · Maks. 1 MB"
                        accept=".jpg,.jpeg,.png,.webp"
                        maxSizeMb={1}
                        previewAspectClass="aspect-1055/1491"
                        existingUrl={editingMaterial?.resolved_cover_url ?? null}
                        error={errors.cover_image}
                        bind:files={materialCoverFiles}
                        onchange={(selected) => {
                            newMaterial.cover_image = selected[0] ?? null;
                        }}
                    />
                </div>

                <div class="space-y-3 rounded-lg border bg-background p-4">
                    {#if editingMaterial?.material_file_path}
                        <FileActionRow
                            variant="surface"
                            fileName={editingMaterial.material_file_name ?? 'Modul'}
                            label="File saat ini"
                            downloadUrl={`/admin/materials/${editingMaterial.id}/download/material`}
                            onpreview={() =>
                                openFilePreview(
                                    'File Modul',
                                    editingMaterial.material_file_name ?? 'Modul',
                                    editingMaterial.resolved_material_file_url,
                                    `/admin/materials/${editingMaterial.id}/download/material`,
                                )}
                        >
                            {#snippet trailing()}
                                <button
                                    type="button"
                                    onclick={() => deleteMaterialFile(editingMaterial, 'material', 'File modul')}
                                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border border-rose-200 bg-rose-50/70 px-2.5 text-xs font-medium text-rose-700 transition-colors hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70"
                                >
                                    <Trash2 class="size-3.5" aria-hidden="true" />
                                    Hapus
                                </button>
                            {/snippet}
                        </FileActionRow>
                    {/if}
                    <FileUploadField
                        label="File Modul (opsional)"
                        hint={editingMaterial?.material_file_name
                            ? 'Biarkan kosong jika tidak ingin mengganti file saat ini.'
                            : 'PDF/PPT/DOC/ZIP · Maks. 20 MB'}
                        accept=".pdf,.ppt,.pptx,.doc,.docx,.zip"
                        maxSizeMb={20}
                        error={errors.material_file}
                        bind:files={materialDocFiles}
                        onchange={(selected) => {
                            newMaterial.material_file = selected[0] ?? null;
                        }}
                    />
                </div>

                <div class="space-y-3 rounded-lg border bg-background p-4">
                    {#if editingMaterial?.assignment_file_path}
                        <FileActionRow
                            variant="surface"
                            fileName={editingMaterial.assignment_file_name ?? 'Lampiran Tugas'}
                            label="File saat ini"
                            downloadUrl={`/admin/materials/${editingMaterial.id}/download/assignment`}
                            onpreview={() =>
                                openFilePreview(
                                    'File Lampiran Tugas',
                                    editingMaterial.assignment_file_name ?? 'Lampiran Tugas',
                                    editingMaterial.resolved_assignment_file_url,
                                    `/admin/materials/${editingMaterial.id}/download/assignment`,
                                )}
                        >
                            {#snippet trailing()}
                                <button
                                    type="button"
                                    onclick={() => deleteMaterialFile(editingMaterial, 'assignment', 'File lampiran tugas')}
                                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border border-rose-200 bg-rose-50/70 px-2.5 text-xs font-medium text-rose-700 transition-colors hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70"
                                >
                                    <Trash2 class="size-3.5" aria-hidden="true" />
                                    Hapus
                                </button>
                            {/snippet}
                        </FileActionRow>
                    {/if}
                    <FileUploadField
                        label="File Lampiran Tugas (opsional)"
                        hint={editingMaterial?.assignment_file_name
                            ? 'Biarkan kosong jika tidak ingin mengganti file saat ini.'
                            : 'PDF/DOC/ZIP · Maks. 20 MB'}
                        accept=".pdf,.doc,.docx,.zip"
                        maxSizeMb={20}
                        error={errors.assignment_file}
                        bind:files={assignmentDocFiles}
                        onchange={(selected) => {
                            newMaterial.assignment_file = selected[0] ?? null;
                        }}
                    />
                </div>
            </div>
        </div>

        <DialogFooter class="mt-2 gap-2">
            <Button
                type="button"
                variant="outline"
                onclick={() => {
                    materialDialogOpen = false;
                    resetMaterialForm();
                }}
            >
                Batal
            </Button>
            <Button
                type="button"
                onclick={saveMaterial}
                loading={saving}
                loadingText={editingMaterial ? 'Menyimpan...' : 'Menambahkan...'}
            >
                {#if editingMaterial}
                    <Save class="mr-1.5 size-4" /> Simpan Perubahan Materi
                {:else}
                    <Plus class="mr-1.5 size-4" /> Tambah Materi
                {/if}
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>

<Dialog bind:open={previewOpen}>
    <DialogContent class="z-60 max-h-[90vh] overflow-y-auto sm:max-w-3xl">
        {#if previewFile}
            <div class="space-y-1">
                <DialogTitle class="break-all text-sm font-bold">
                    {previewFile.label}: {previewFile.name}
                </DialogTitle>
            </div>
            <div class="overflow-hidden rounded-lg border bg-muted/30">
                {#if previewFile.url && (isImageFile(previewFile.url) || isImageFile(previewFile.name))}
                    <div class="flex max-h-[65vh] items-center justify-center p-2">
                        <img
                            src={previewFile.url}
                            alt={previewFile.name}
                            class="max-h-[60vh] w-auto max-w-full rounded object-contain"
                        />
                    </div>
                {:else if previewFile.url && (isPdfFile(previewFile.url) || isPdfFile(previewFile.name))}
                    <iframe
                        src={previewFile.url}
                        title={previewFile.name}
                        class="h-[65vh] w-full bg-white"
                    ></iframe>
                {:else}
                    <div class="flex flex-col items-center justify-center gap-2 p-10 text-center text-sm text-muted-foreground">
                        <p>Format file ini tidak dapat dipratinjau langsung di browser.</p>
                    </div>
                {/if}
            </div>
            <DialogFooter class="gap-2 sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    {#if previewFile.downloadUrl}
                        <a
                            href={previewFile.downloadUrl}
                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-(--bbp-border) px-3 text-sm font-medium hover:bg-muted"
                        >
                            <Download class="size-4" aria-hidden="true" />
                            Unduh
                        </a>
                    {/if}
                    {#if previewFile.url}
                        <a
                            href={previewFile.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-(--bbp-border) px-3 text-sm font-medium hover:bg-muted"
                        >
                            Buka di Tab Baru
                        </a>
                    {/if}
                </div>
                <Button type="button" onclick={() => (previewOpen = false)}>Tutup</Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title={pendingDelete?.title}
    description={pendingDelete?.description}
    loading={deleting}
    onConfirm={() => pendingDelete?.action()}
/>
