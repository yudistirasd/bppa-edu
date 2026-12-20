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
    import BookOpen from '@lucide/svelte/icons/book-open';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Download from '@lucide/svelte/icons/download';
    import Plus from '@lucide/svelte/icons/plus';
    import Save from '@lucide/svelte/icons/save';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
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
        has_assignment: boolean;
        assignment_instruction: string | null;
        assignment_file_path: string | null;
        assignment_file_name: string | null;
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
        package_discount_note: string | null;
        is_recommended_package: boolean;
        quota: number;
        passing_score: string;
        has_final_project: boolean;
        final_project_brief: string | null;
        summary: string;
        resolved_cover_url?: string | null;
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

    let form = $state({
        name: '',
        category: 'Produktivitas & Desain',
        total_meetings: 8,
        package_fee: 400000,
        per_meeting_fee: 50000,
        registration_fee: 150000,
        package_discount_note: '',
        is_recommended_package: false,
        quota: 20,
        passing_score: 'Nilai min. 80',
        has_final_project: false,
        final_project_brief: '',
        summary: '',
        cover_image: null as File | null,
        outputsText: '',
        docsText: 'Sertifikat\nTranskrip Nilai\nPortofolio',
        sort_order: 0,
        is_active: true,
    });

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
                package_discount_note: '',
                is_recommended_package: false,
                quota: 20,
                passing_score: 'Nilai min. 80',
                has_final_project: false,
                final_project_brief: '',
                summary: '',
                cover_image: null,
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
            package_discount_note: cls.package_discount_note ?? '',
            is_recommended_package: cls.is_recommended_package,
            quota: cls.quota,
            passing_score: cls.passing_score,
            has_final_project: cls.has_final_project,
            final_project_brief: cls.final_project_brief ?? '',
            summary: cls.summary,
            cover_image: null,
            outputsText: (cls.outputs ?? []).join('\n'),
            docsText: (cls.graduation_documents ?? []).join('\n'),
            sort_order: cls.sort_order,
            is_active: cls.is_active,
        };
    }

    $effect(() => {
        loadClassIntoForm(selectedClass);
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
            package_discount_note: form.package_discount_note || null,
            is_recommended_package: form.is_recommended_package,
            quota: Number(form.quota),
            passing_score: form.passing_score,
            has_final_project: form.has_final_project,
            final_project_brief: form.final_project_brief || null,
            summary: form.summary,
            ...(form.cover_image ? { cover_image: form.cover_image } : {}),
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
            title: 'Hapus Kelas Ini?',
            description: `Kelas "${target.name}" beserta materi dan jadwalnya akan dihapus permanen.`,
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

    function addMaterial(): void {
        if (!selectedClass) return;
        saving = true;
        router.post(
            `/admin/classes/${selectedClass.id}/materials`,
            {
                meeting_label: newMaterial.meeting_label,
                title: newMaterial.title,
                targets: newMaterial.targetsText.split('\n').map((s) => s.trim()).filter(Boolean),
                deliverable: newMaterial.deliverable,
                has_assignment: newMaterial.has_assignment,
                assignment_instruction: newMaterial.assignment_instruction || null,
                is_final_project: newMaterial.is_final_project,
                cover_image: newMaterial.cover_image,
                material_file: newMaterial.material_file,
                assignment_file: newMaterial.assignment_file,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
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
                },
                onError: (errors) => showErrorToast(errors),
                onFinish: () => (saving = false),
            },
        );
    }

    function requestDeleteMaterial(mat: MaterialRecord): void {
        pendingDelete = {
            title: 'Hapus Materi Ini?',
            description: `Materi "${mat.title}" (${mat.meeting_label}) akan dihapus permanen.`,
            action: () => {
                deleting = true;
                router.delete(`/admin/materials/${mat.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmOpen = false;
                        pendingDelete = null;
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
                Kelola master kelas, biaya paket, proyek akhir, upload modul/tugas (disk: {materialsDisk}), dan jadwal reguler.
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
                <button
                    type="button"
                    onclick={() => {
                        selectedId = cls.id;
                    }}
                    class="flex w-full cursor-pointer flex-col rounded-lg border p-3 text-left transition-colors {selectedId === cls.id
                        ? 'border-primary bg-primary/5'
                        : 'border-border bg-card hover:bg-accent/50'}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold">{cls.name}</span>
                        <span class="text-xs text-muted-foreground">{cls.total_meetings}x</span>
                    </div>
                    <span class="mt-1 text-xs text-muted-foreground">
                        Kuota {cls.quota} | {cls.materials.length} materi
                    </span>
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
                        Info &amp; Biaya Kelas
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
                    <Button type="button" variant="destructive" size="sm" onclick={requestDeleteClass}>
                        <Trash2 class="mr-1.5 size-4" /> Hapus Kelas
                    </Button>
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
                            <Label>Biaya Paket (Rp)</Label>
                            <Input type="number" bind:value={form.package_fee} />
                            <InputError message={errors.package_fee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Biaya / Pertemuan (Rp)</Label>
                            <Input type="number" bind:value={form.per_meeting_fee} />
                            <InputError message={errors.per_meeting_fee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Biaya Pendaftaran (Rp)</Label>
                            <Input type="number" bind:value={form.registration_fee} />
                            <InputError message={errors.registration_fee} />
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

                    <div class="grid gap-1.5">
                        <Label>Catatan Rekomendasi Diskon Paket</Label>
                        <Input bind:value={form.package_discount_note} />
                        <InputError message={errors.package_discount_note} />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Ringkasan Kelas</Label>
                        <Input bind:value={form.summary} />
                        <InputError message={errors.summary} />
                    </div>

                    <div class="grid gap-3 rounded-lg border bg-muted/20 p-3.5 sm:grid-cols-[110px_1fr] sm:items-center">
                        {#if selectedClass?.resolved_cover_url}
                            <img
                                src={selectedClass.resolved_cover_url}
                                alt={`Cover ${selectedClass.name}`}
                                class="aspect-[1055/1491] w-full rounded-md border bg-slate-900 object-contain"
                            />
                        {:else}
                            <div class="flex aspect-[1055/1491] w-full items-center justify-center rounded-md border border-dashed text-center text-xs text-muted-foreground">
                                Tanpa Cover
                            </div>
                        {/if}
                        <div class="grid gap-1.5">
                            <Label>Cover Kelas (Upload ke R2, rasio 1055:1491 / A4, maks. 1MB)</Label>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                onchange={(e) => {
                                    form.cover_image = (e.target as HTMLInputElement).files?.[0] ?? null;
                                }}
                                class="text-xs"
                            />
                            <InputError message={errors.cover_image} />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-6 py-1">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.is_recommended_package} class="size-4" />
                            Rekomendasi Paket (Featured)
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.has_final_project} class="size-4" />
                            Memiliki Proyek Akhir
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
                        <Button type="button" onclick={saveClass} disabled={saving}>
                            <Save class="mr-1.5 size-4" />
                            {selectedClass ? 'Simpan Perubahan Kelas' : 'Buat Kelas'}
                        </Button>
                    </div>
                </div>
            {:else if activeTab === 'materials' && selectedClass}
                <div class="mt-5 space-y-6">
                    <div class="space-y-3">
                        {#each selectedClass.materials as mat (mat.id)}
                            <div class="flex flex-col justify-between gap-3 rounded-lg border p-4 sm:flex-row sm:items-start">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                    {#if mat.resolved_cover_url}
                                        <img
                                            src={mat.resolved_cover_url}
                                            alt={`Cover ${mat.title}`}
                                            class="aspect-[1055/1491] w-20 shrink-0 rounded-md border bg-slate-900 object-contain"
                                        />
                                    {/if}
                                    <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">
                                            {mat.meeting_label}
                                        </span>
                                        <h3 class="text-sm font-bold">{mat.title}</h3>
                                        {#if mat.is_final_project}
                                            <span class="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
                                                Proyek Akhir
                                            </span>
                                        {/if}
                                    </div>
                                    <p class="text-xs text-muted-foreground">Hasil karya: {mat.deliverable}</p>
                                    <div class="flex flex-wrap gap-3 pt-1 text-xs">
                                        {#if mat.material_file_path}
                                            <a
                                                href={`/admin/materials/${mat.id}/download/material`}
                                                class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                            >
                                                <Download class="size-3.5" />
                                                Modul: {mat.material_file_name}
                                            </a>
                                        {/if}
                                        {#if mat.assignment_file_path}
                                            <a
                                                href={`/admin/materials/${mat.id}/download/assignment`}
                                                class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                            >
                                                <Download class="size-3.5" />
                                                Tugas: {mat.assignment_file_name}
                                            </a>
                                        {/if}
                                    </div>
                                </div>
                                </div>
                                <Button type="button" variant="ghost" size="icon" onclick={() => requestDeleteMaterial(mat)}>
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        {/each}
                    </div>

                    <div class="space-y-4 rounded-lg border bg-muted/30 p-4">
                        <h3 class="text-sm font-bold">Tambah Materi &amp; Upload Modul/Tugas</h3>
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
                            <Label>Hasil Karya</Label>
                            <Input bind:value={newMaterial.deliverable} placeholder="Contoh: 3 surat resmi & sertifikat" />
                            <InputError message={errors.deliverable} />
                        </div>
                        <div class="flex flex-wrap gap-6">
                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" bind:checked={newMaterial.has_assignment} class="size-4" />
                                Ada Tugas Praktik
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" bind:checked={newMaterial.is_final_project} class="size-4" />
                                Bagian Proyek Akhir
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
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="grid gap-1">
                                <Label>Cover Materi (JPG/PNG/WebP, maks. 1MB)</Label>
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    onchange={(e) => {
                                        newMaterial.cover_image = (e.target as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="text-xs"
                                />
                                <InputError message={errors.cover_image} />
                            </div>
                            <div class="grid gap-1">
                                <Label>File Modul (PDF/PPT/DOC/ZIP)</Label>
                                <input
                                    type="file"
                                    accept=".pdf,.ppt,.pptx,.doc,.docx,.zip"
                                    onchange={(e) => {
                                        newMaterial.material_file = (e.target as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="text-xs"
                                />
                                <InputError message={errors.material_file} />
                            </div>
                            <div class="grid gap-1">
                                <Label>File Lampiran Tugas (opsional)</Label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx,.zip"
                                    onchange={(e) => {
                                        newMaterial.assignment_file = (e.target as HTMLInputElement).files?.[0] ?? null;
                                    }}
                                    class="text-xs"
                                />
                                <InputError message={errors.assignment_file} />
                            </div>
                        </div>
                        <Button type="button" onclick={addMaterial} disabled={saving}>
                            <Plus class="mr-1.5 size-4" /> Tambah Materi
                        </Button>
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
                        <Button type="button" onclick={addSchedule} disabled={saving}>
                            <Plus class="mr-1.5 size-4" /> Tambah Jadwal
                        </Button>
                    </div>
                </div>
            {/if}
        </div>
    </div>
</div>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title={pendingDelete?.title}
    description={pendingDelete?.description}
    loading={deleting}
    onConfirm={() => pendingDelete?.action()}
/>
