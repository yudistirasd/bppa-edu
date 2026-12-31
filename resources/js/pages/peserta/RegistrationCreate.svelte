<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pendaftaran', href: '/peserta/pendaftaran' },
            { title: 'Daftar Baru', href: '/peserta/pendaftaran/baru' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { useForm } from '@inertiajs/svelte';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Check from '@lucide/svelte/icons/check';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Flame from '@lucide/svelte/icons/flame';
    import Lock from '@lucide/svelte/icons/lock';
    import Minus from '@lucide/svelte/icons/minus';
    import Plus from '@lucide/svelte/icons/plus';
    import ShoppingBag from '@lucide/svelte/icons/shopping-bag';
    import Sparkles from '@lucide/svelte/icons/sparkles';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import CoursePricingBreakdown from '@/components/CoursePricingBreakdown.svelte';
    import FileActionRow from '@/components/FileActionRow.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { formatRupiah } from '@/lib/registration';

    interface WaveOption {
        id: string;
        name: string;
        status: string;
        period: string;
        quotaNote: string;
    }

    interface RemainingMeeting {
        id: string;
        meeting_label: string;
        title: string;
        cover_url: string | null;
    }

    interface ClassOption {
        id: string;
        slug: string;
        name: string;
        category: string;
        summary: string;
        outputs: string[];
        cover_url: string | null;
        total_meetings: number;
        package_fee: number;
        exam_fee: number;
        gross_package_total: number;
        discount_percent: number;
        discount_amount: number;
        total_after_discount: number;
        per_meeting_fee: number;
        registration_fee: number;
        normal_package_total: number;
        savings_amount: number;
        package_discount_note: string | null;
        is_recommended_package: boolean;
        quota: number;
        has_paid_package: boolean;
        has_paid_in_class?: boolean;
        unlocked_count: number;
        remaining_meetings: RemainingMeeting[];
    }

    interface MerchandiseOption {
        name: string;
        price: number;
        image: string | null;
    }

    interface MerchandiseCatalog {
        title: string;
        subtitle: string;
        items: MerchandiseOption[];
    }

    let {
        waves = [],
        classes = [],
        hasPriorRegistration = false,
        templates,
        merchandise = null,
    }: {
        waves?: WaveOption[];
        classes?: ClassOption[];
        hasPriorRegistration?: boolean;
        templates: {
            tata_tertib_url: string | null;
            surat_pernyataan_url: string | null;
        };
        merchandise?: MerchandiseCatalog | null;
    } = $props();

    function isWaveOpen(wave: WaveOption): boolean {
        return wave.status.trim().toLowerCase() === 'dibuka';
    }

    const form = useForm<{
        wave_id: string;
        course_class_id: string;
        purchase_type: 'package' | 'per_meeting';
        meeting_count: number;
        tata_tertib_file: File | null;
        surat_pernyataan_file: File | null;
        merchandise: Array<{ name: string; qty: number }>;
    }>(
        untrack(() => {
            const firstAvailableClass = classes.find(
                (c) => !c.has_paid_package && c.remaining_meetings.length > 0,
            );
            const defaultWave = waves.find((w) => isWaveOpen(w));

            return {
                wave_id: defaultWave?.id ?? '',
                course_class_id: firstAvailableClass?.id ?? '',
                purchase_type: 'package' as const,
                meeting_count: 1,
                tata_tertib_file: null,
                surat_pernyataan_file: null,
                merchandise: [],
            };
        }),
    );

    let merchandiseQty = $state<Record<string, number>>({});

    const merchandiseItems = $derived(merchandise?.items ?? []);
    const selectedMerchandise = $derived(
        merchandiseItems
            .map((item) => {
                const qty = Math.max(0, Math.min(99, Number(merchandiseQty[item.name] ?? 0)));
                return {
                    ...item,
                    qty,
                    subtotal: item.price * qty,
                };
            })
            .filter((item) => item.qty > 0),
    );
    const merchandiseTotal = $derived(
        selectedMerchandise.reduce((sum, item) => sum + item.subtotal, 0),
    );

    function setMerchandiseQty(name: string, nextQty: number) {
        const clamped = Math.max(0, Math.min(99, nextQty));
        if (clamped === 0) {
            const next = { ...merchandiseQty };
            delete next[name];
            merchandiseQty = next;
        } else {
            merchandiseQty = { ...merchandiseQty, [name]: clamped };
        }
    }

    const selectedClass = $derived(
        classes.find((c) => c.id === form.course_class_id) ?? null,
    );
    const maxMeetings = $derived(selectedClass?.remaining_meetings.length ?? 0);
    const clampedMeetingCount = $derived(
        Math.min(Math.max(1, Number(form.meeting_count) || 1), Math.max(1, maxMeetings)),
    );
    const previewMeetings = $derived(
        selectedClass ? selectedClass.remaining_meetings.slice(0, clampedMeetingCount) : [],
    );

    const subtotal = $derived.by(() => {
        if (!selectedClass) {
            return 0;
        }
        if (form.purchase_type === 'package') {
            return selectedClass.total_after_discount;
        }
        return clampedMeetingCount * selectedClass.per_meeting_fee;
    });

    const registrationFee = $derived(
        selectedClass ? selectedClass.registration_fee : 0,
    );
    const examFee = $derived(
        selectedClass ? selectedClass.exam_fee : 0,
    );
    const classTotalAmount = $derived(
        form.purchase_type === 'package' && selectedClass
            ? selectedClass.total_after_discount
            : subtotal + registrationFee + examFee,
    );
    const totalAmount = $derived(classTotalAmount + merchandiseTotal);

    function handleClassChange(classId: string) {
        form.course_class_id = classId;
        form.meeting_count = 1;
    }

    function submit(e: SubmitEvent) {
        e.preventDefault();
        form.meeting_count = clampedMeetingCount;
        form.merchandise = selectedMerchandise.map((item) => ({
            name: item.name,
            qty: item.qty,
        }));
        form.post('/peserta/pendaftaran', {
            forceFormData: true,
        });
    }
</script>

<AppHead title="Daftar Kelas Baru" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Formulir Pendaftaran Kelas
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Pilih gelombang, kelas, unduh template berkas, lalu unggah hasil tanda tangan basah wali murid.
        </p>
    </div>

    <form onsubmit={submit} class="grid gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-8">
            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-3">
                <h2 class="text-base font-bold text-(--bbp-navy)">1. Pilih Gelombang</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    {#each waves as wave (wave.id)}
                        {@const open = isWaveOpen(wave)}
                        {@const selected = form.wave_id === wave.id}
                        <button
                            type="button"
                            disabled={!open}
                            onclick={() => {
                                if (open) {
                                    form.wave_id = wave.id;
                                }
                            }}
                            class="rounded-xl border-2 p-3.5 text-left transition-colors {open
                                ? selected
                                    ? 'border-[#0B3D91] bg-[#0B3D91]/5 ring-1 ring-[#0B3D91]/30'
                                    : 'border-emerald-300 bg-(--bbp-bg) hover:border-[#0B3D91] dark:border-emerald-800'
                                : 'cursor-not-allowed border-dashed border-(--bbp-border) bg-(--bbp-bg)/50 opacity-60'}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold {open ? 'text-(--bbp-text)' : 'text-(--bbp-muted)'}">
                                    {wave.name}
                                </span>
                                {#if wave.status}
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[11px] font-semibold {open
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400'}"
                                    >
                                        {wave.status}
                                    </span>
                                {/if}
                            </div>
                            <p class="mt-1.5 text-xs text-(--bbp-muted)">{wave.period}</p>
                            {#if wave.quotaNote}
                                <p class="mt-0.5 text-[11px] font-medium {open ? 'text-(--bbp-navy)' : 'text-(--bbp-muted)'}">
                                    {wave.quotaNote}
                                </p>
                            {/if}
                            {#if !open}
                                <p class="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-(--bbp-muted)">
                                    <Lock class="size-3" aria-hidden="true" />
                                    Belum dibuka
                                </p>
                            {/if}
                        </button>
                    {/each}
                </div>
                <InputError message={form.errors.wave_id} />
            </section>

            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">2. Pilih Kelas</h2>

                <div class="grid gap-5 md:grid-cols-2">
                    {#each classes as cls (cls.id)}
                        {@const disabled = cls.has_paid_package || cls.remaining_meetings.length === 0}
                        {@const selected = form.course_class_id === cls.id}
                        <button
                            type="button"
                            {disabled}
                            onclick={() => handleClassChange(cls.id)}
                            class="group flex flex-col overflow-hidden rounded-2xl border-2 bg-(--bbp-bg) text-left shadow-xs transition-all duration-200 {disabled
                                ? 'cursor-not-allowed border-dashed border-(--bbp-border) opacity-65'
                                : selected
                                    ? 'border-[#0B3D91] ring-2 ring-[#0B3D91]/20'
                                    : 'border-(--bbp-border) hover:-translate-y-0.5 hover:border-(--bbp-blue) hover:shadow-md'}"
                        >
                            <div class="relative aspect-1055/1491 w-full overflow-hidden bg-[#072963]">
                                {#if cls.cover_url}
                                    <img
                                        src={cls.cover_url}
                                        alt={`Cover ${cls.name}`}
                                        class="h-full w-full object-contain object-center transition-transform duration-300 group-hover:scale-[1.02]"
                                        loading="lazy"
                                    />
                                    <div
                                        aria-hidden="true"
                                        class="pointer-events-none absolute inset-0 bg-linear-to-t from-slate-950/60 via-transparent to-slate-950/20"
                                    ></div>
                                {:else}
                                    <div class="flex h-full w-full flex-col items-center justify-center bg-[#0B3D91] px-6 text-center text-white">
                                        <BookOpen class="size-9 text-amber-300" aria-hidden="true" />
                                        <p class="mt-2.5 text-lg font-bold tracking-tight">{cls.name}</p>
                                        <p class="mt-0.5 text-xs text-slate-200">{cls.category}</p>
                                    </div>
                                {/if}

                                <div class="absolute top-3 right-3 left-3 flex flex-wrap items-start justify-between gap-2">
                                    <span class="rounded-md bg-slate-950/75 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur-xs">
                                        {cls.category}
                                    </span>

                                    {#if cls.has_paid_package}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                                            Anda sudah berinvestasi
                                        </span>
                                    {:else if cls.remaining_meetings.length === 0}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                                            Semua pertemuan lunas
                                        </span>
                                    {:else if selected}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-[#0B3D91] px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                                            Dipilih
                                        </span>
                                    {:else if cls.unlocked_count > 0}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-sky-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                                            {cls.unlocked_count}/{cls.total_meetings} pertemuan diambil
                                        </span>
                                    {:else if cls.is_recommended_package}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-slate-950 shadow-xs">
                                            <Award class="size-3.5" aria-hidden="true" />
                                            Pilihan Favorit
                                        </span>
                                    {/if}
                                </div>

                                <div class="absolute right-3 bottom-3 left-3 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-white">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-[#0B3D91]/90 px-2.5 py-1">
                                        <BookOpen class="size-3.5" aria-hidden="true" />
                                        {cls.total_meetings} Pertemuan
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-950/75 px-2.5 py-1">
                                        <Users class="size-3.5 text-amber-300" aria-hidden="true" />
                                        Kuota {cls.quota}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-4">
                                <div>
                                    <h3 class="text-lg font-bold tracking-tight text-(--bbp-text)">
                                        {cls.name}
                                    </h3>
                                    <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-(--bbp-muted)">
                                        {cls.summary}
                                    </p>

                                    <CoursePricingBreakdown
                                        class="mt-3"
                                        compact={true}
                                        sessions={cls.total_meetings}
                                        perSessionFee={formatRupiah(cls.per_meeting_fee)}
                                        tuitionTotal={formatRupiah(cls.package_fee)}
                                        registrationFee={cls.has_paid_in_class
                                            ? 'Rp0 (Lunas)'
                                            : `${formatRupiah(cls.registration_fee)}${hasPriorRegistration ? ' (50%)' : ''}`}
                                        examFee={cls.exam_fee > 0 ? formatRupiah(cls.exam_fee) : undefined}
                                        totalFee={formatRupiah(cls.total_after_discount)}
                                        grossTotal={cls.gross_package_total > 0
                                            ? formatRupiah(cls.gross_package_total)
                                            : undefined}
                                        discountPercent={cls.discount_percent}
                                        discountAmount={cls.discount_amount > 0
                                            ? formatRupiah(cls.discount_amount)
                                            : undefined}
                                    />

                                    {#if cls.has_paid_package}
                                        <p class="mt-3 flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            <CheckCircle2 class="size-4 shrink-0" aria-hidden="true" />
                                            Anda sudah berinvestasi pada kelas ini (paket penuh).
                                        </p>
                                    {:else if cls.remaining_meetings.length === 0}
                                        <p class="mt-3 flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            <CheckCircle2 class="size-4 shrink-0" aria-hidden="true" />
                                            Seluruh pertemuan kelas ini sudah Anda ambil secara fleksibel.
                                        </p>
                                    {:else if cls.unlocked_count > 0}
                                        <p class="mt-3 flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                                            <CheckCircle2 class="size-4 shrink-0" aria-hidden="true" />
                                            {cls.unlocked_count} dari {cls.total_meetings} pertemuan sudah diambil. Lanjutkan sisa pertemuan.
                                        </p>
                                    {/if}

                                    {#if cls.outputs.length > 0}
                                        <ul class="mt-3 space-y-1.5 text-xs text-(--bbp-text)">
                                            {#each cls.outputs.slice(0, 3) as output (output)}
                                                <li class="flex items-start gap-2">
                                                    <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-(--bbp-surface) text-(--bbp-navy)" aria-hidden="true">
                                                        <Check class="size-3" />
                                                    </span>
                                                    <span class="leading-snug">{output}</span>
                                                </li>
                                            {/each}
                                        </ul>
                                    {/if}
                                </div>
                            </div>
                        </button>
                    {/each}
                </div>
                <InputError message={form.errors.course_class_id} />
            </section>

            {#if selectedClass}
                <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-(--bbp-navy)">3. Pilih Skema Investasi</h2>
                        <p class="mt-0.5 text-xs text-(--bbp-muted)">
                            Pilih cara investasi belajar terbaik untuk kelas <strong>{selectedClass.name}</strong>.
                        </p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <button
                            type="button"
                            onclick={() => (form.purchase_type = 'package')}
                            class="relative flex flex-col justify-between rounded-xl border-2 p-4 text-left transition-colors {form.purchase_type === 'package'
                                ? 'border-[#0B3D91] bg-[#0B3D91]/5'
                                : 'border-amber-400/70 bg-(--bbp-bg) hover:border-[#0B3D91]'}"
                        >
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-0.5 text-[11px] font-bold text-slate-950">
                                        <Sparkles class="size-3" aria-hidden="true" />
                                        Paling Hemat &amp; Direkomendasikan
                                    </span>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                        <Flame class="size-3.5" aria-hidden="true" />
                                        Kuota {selectedClass.quota} kursi
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-(--bbp-navy)">
                                    Paket 1 Kelas Penuh
                                </h3>
                                <p class="text-xs text-(--bbp-muted)">
                                    Buka seluruh {selectedClass.total_meetings} pertemuan sekaligus, tugas akhir, serta prioritas penilaian sertifikat &amp; transkrip.
                                </p>
                            </div>

                            <div class="mt-4 space-y-1">
                                {#if selectedClass.savings_amount > 0}
                                    <p class="text-xs text-(--bbp-muted) line-through">
                                        {formatRupiah(selectedClass.normal_package_total)}
                                    </p>
                                {/if}
                                <p class="text-2xl font-extrabold text-[#0B3D91] dark:text-sky-300">
                                    {formatRupiah(selectedClass.total_after_discount)}
                                </p>
                                {#if selectedClass.discount_percent > 0}
                                    <p class="inline-flex rounded bg-emerald-600 px-2 py-0.5 text-xs font-bold text-white">
                                        Hemat {selectedClass.discount_percent}% ({formatRupiah(selectedClass.discount_amount)})
                                    </p>
                                {:else if selectedClass.savings_amount > 0}
                                    <p class="inline-flex rounded bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Hemat {formatRupiah(selectedClass.savings_amount)} dibanding per pertemuan
                                    </p>
                                {/if}
                                {#if selectedClass.package_discount_note}
                                    <p class="text-[11px] font-medium text-(--bbp-gold)">
                                        {selectedClass.package_discount_note}
                                    </p>
                                {/if}
                            </div>
                        </button>

                        <button
                            type="button"
                            onclick={() => (form.purchase_type = 'per_meeting')}
                            class="flex flex-col justify-between rounded-xl border p-4 text-left transition-colors {form.purchase_type === 'per_meeting'
                                ? 'border-(--bbp-blue) bg-(--bbp-blue)/5 ring-1 ring-(--bbp-blue)'
                                : 'border-(--bbp-border) bg-(--bbp-bg) hover:border-(--bbp-blue)'}"
                        >
                            <div class="space-y-2">
                                <span class="inline-flex rounded-full bg-(--bbp-surface) px-2.5 py-0.5 text-[11px] font-semibold text-(--bbp-muted)">
                                    Fleksibel Bertahap
                                </span>
                                <h3 class="text-base font-bold text-(--bbp-text)">
                                    Fleksibel Per Pertemuan
                                </h3>
                                <p class="text-xs text-(--bbp-muted)">
                                    Belajar bertahap sesuai kebutuhan — materi dibuka berurutan agar pemahaman tetap terstruktur.
                                </p>
                            </div>

                            <div class="mt-4 space-y-1">
                                <p class="text-xl font-bold text-(--bbp-text)">
                                    {formatRupiah(selectedClass.per_meeting_fee)}
                                    <span class="text-xs font-normal text-(--bbp-muted)">/ pertemuan</span>
                                </p>
                                <p class="text-[11px] text-(--bbp-muted)">
                                    Tidak bisa memilih materi secara acak. Sisa pertemuan: {maxMeetings}.
                                </p>
                            </div>
                        </button>
                    </div>

                    {#if form.purchase_type === 'per_meeting'}
                        <div class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4 space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <Label for="meeting_count">Jumlah Pertemuan (Berurutan)</Label>
                                    <p class="text-xs text-(--bbp-muted)">
                                        Pilih 1 sampai {maxMeetings} pertemuan.
                                    </p>
                                </div>
                                <div class="inline-flex items-center overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-surface)">
                                    <button
                                        type="button"
                                        aria-label="Kurangi jumlah pertemuan"
                                        disabled={clampedMeetingCount <= 1}
                                        onclick={() => {
                                            form.meeting_count = Math.max(1, clampedMeetingCount - 1);
                                        }}
                                        class="inline-flex size-10 items-center justify-center text-(--bbp-navy) transition-colors hover:bg-(--bbp-bg) disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        <Minus class="size-4" aria-hidden="true" />
                                    </button>
                                    <span
                                        id="meeting_count"
                                        class="inline-flex h-10 min-w-12 items-center justify-center border-x border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm font-bold text-(--bbp-text) tabular-nums"
                                    >
                                        {clampedMeetingCount}
                                    </span>
                                    <button
                                        type="button"
                                        aria-label="Tambah jumlah pertemuan"
                                        disabled={clampedMeetingCount >= maxMeetings}
                                        onclick={() => {
                                            form.meeting_count = Math.min(maxMeetings, clampedMeetingCount + 1);
                                        }}
                                        class="inline-flex size-10 items-center justify-center text-(--bbp-navy) transition-colors hover:bg-(--bbp-bg) disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        <Plus class="size-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                            <InputError message={form.errors.meeting_count} />

                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-(--bbp-navy)">
                                    Pertemuan yang akan terbuka ({previewMeetings.length}):
                                </p>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    {#each previewMeetings as m (m.id)}
                                        <div class="overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-surface)">
                                            {#if m.cover_url}
                                                <div class="aspect-16/10 w-full overflow-hidden bg-(--bbp-bg)">
                                                    <img
                                                        src={m.cover_url}
                                                        alt={`Cover ${m.meeting_label}: ${m.title}`}
                                                        class="h-full w-full object-cover"
                                                        loading="lazy"
                                                    />
                                                </div>
                                            {/if}
                                            <div class="p-3 text-xs">
                                                <span class="font-bold text-(--bbp-navy)">{m.meeting_label}</span>
                                                <p class="mt-0.5 font-medium text-(--bbp-text)">{m.title}</p>
                                            </div>
                                        </div>
                                    {/each}
                                </div>
                            </div>

                            {#if selectedClass.savings_amount > 0 && clampedMeetingCount >= Math.max(2, Math.floor(selectedClass.total_meetings / 2))}
                                <p class="rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                                    Tip: dengan mengambil <strong>Paket 1 Kelas Penuh</strong> ({formatRupiah(selectedClass.package_fee)}), Anda langsung hemat <strong>{formatRupiah(selectedClass.savings_amount)}</strong> dan semua materi langsung terbuka.
                                </p>
                            {/if}
                        </div>
                    {/if}
                </section>
            {/if}

            {#if merchandiseItems.length > 0}
                <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-(--bbp-navy)">
                                4. {merchandise?.title || 'Merchandise Resmi'}
                            </h2>
                            {#if merchandise?.subtitle}
                                <p class="text-xs text-(--bbp-muted)">
                                    {merchandise.subtitle}
                                </p>
                            {:else}
                                <p class="text-xs text-(--bbp-muted)">
                                    Tambahkan merchandise resmi BBP Academy bersama pendaftaran Anda jika berminat.
                                </p>
                            {/if}
                        </div>
                        {#if selectedMerchandise.length > 0}
                            <span class="rounded-full bg-[#0B3D91]/10 px-2.5 py-1 text-xs font-semibold text-[#0B3D91] dark:bg-sky-950/60 dark:text-sky-300">
                                {selectedMerchandise.reduce((sum, i) => sum + i.qty, 0)} item dipilih
                            </span>
                        {/if}
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {#each merchandiseItems as item (item.name)}
                            {@const qty = merchandiseQty[item.name] ?? 0}
                            <div
                                class="flex flex-col overflow-hidden rounded-xl border-2 bg-(--bbp-bg) transition-colors {qty > 0
                                    ? 'border-[#0B3D91] ring-1 ring-[#0B3D91]/20'
                                    : 'border-(--bbp-border)'}"
                            >
                                <div class="aspect-4/3 w-full overflow-hidden border-b border-(--bbp-border) bg-(--bbp-surface)">
                                    {#if item.image}
                                        <img
                                            src={item.image}
                                            alt={item.name}
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        />
                                    {:else}
                                        <div class="flex h-full w-full items-center justify-center text-(--bbp-muted)">
                                            <ShoppingBag class="size-8 opacity-40" aria-hidden="true" />
                                        </div>
                                    {/if}
                                </div>
                                <div class="flex flex-1 flex-col justify-between gap-3 p-3.5">
                                    <div>
                                        <h3 class="text-sm font-bold text-(--bbp-text)">
                                            {item.name}
                                        </h3>
                                        <p class="mt-0.5 text-sm font-extrabold text-(--bbp-navy) tabular-nums">
                                            {formatRupiah(item.price)}
                                        </p>
                                    </div>

                                    {#if qty === 0}
                                        <button
                                            type="button"
                                            onclick={() => setMerchandiseQty(item.name, 1)}
                                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg border border-(--bbp-border) bg-(--bbp-surface) px-3 text-xs font-semibold text-(--bbp-navy) transition-colors hover:border-[#0B3D91] hover:bg-[#0B3D91]/5"
                                        >
                                            <Plus class="size-3.5" aria-hidden="true" />
                                            Tambah
                                        </button>
                                    {:else}
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="inline-flex items-center overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-surface)">
                                                <button
                                                    type="button"
                                                    aria-label={`Kurangi ${item.name}`}
                                                    onclick={() => setMerchandiseQty(item.name, qty - 1)}
                                                    class="inline-flex size-8 items-center justify-center text-(--bbp-navy) transition-colors hover:bg-(--bbp-bg)"
                                                >
                                                    <Minus class="size-3.5" aria-hidden="true" />
                                                </button>
                                                <span class="inline-flex h-8 min-w-8 items-center justify-center border-x border-(--bbp-border) bg-(--bbp-bg) px-2 text-xs font-bold text-(--bbp-text) tabular-nums">
                                                    {qty}
                                                </span>
                                                <button
                                                    type="button"
                                                    aria-label={`Tambah ${item.name}`}
                                                    disabled={qty >= 99}
                                                    onclick={() => setMerchandiseQty(item.name, qty + 1)}
                                                    class="inline-flex size-8 items-center justify-center text-(--bbp-navy) transition-colors hover:bg-(--bbp-bg) disabled:cursor-not-allowed disabled:opacity-40"
                                                >
                                                    <Plus class="size-3.5" aria-hidden="true" />
                                                </button>
                                            </div>
                                            <span class="text-xs font-bold text-[#0B3D91] tabular-nums dark:text-sky-300">
                                                {formatRupiah(item.price * qty)}
                                            </span>
                                        </div>
                                    {/if}
                                </div>
                            </div>
                        {/each}
                    </div>
                    <InputError message={form.errors.merchandise} />
                </section>
            {/if}

            <section class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-(--bbp-navy)">
                        {merchandiseItems.length > 0 ? '5' : '4'}. Unduh Template &amp; Upload Berkas Bertanda Tangan Basah
                    </h2>
                    <p class="text-xs text-(--bbp-muted)">
                        Cetak dan tandatangani basah oleh wali murid, lalu unggah hasil scan atau foto yang jelas (PDF/JPG/PNG, maks. 5 MB).
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    {#if templates.tata_tertib_url}
                        <FileActionRow
                            fileName="Tata Tertib (PDF)"
                            label="Template Tata Tertib"
                            downloadUrl={templates.tata_tertib_url}
                            downloadName="tata_tertib.pdf"
                        />
                    {:else}
                        <span class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-dashed border-(--bbp-border) bg-(--bbp-bg) px-3 text-xs font-medium text-(--bbp-muted)">
                            Template Tata Tertib belum tersedia
                        </span>
                    {/if}
                    {#if templates.surat_pernyataan_url}
                        <FileActionRow
                            fileName="Surat Pernyataan Orang Tua (PDF)"
                            label="Template Surat Pernyataan Orang Tua"
                            downloadUrl={templates.surat_pernyataan_url}
                            downloadName="surat_pernyataan.pdf"
                        />
                    {:else}
                        <span class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-dashed border-(--bbp-border) bg-(--bbp-bg) px-3 text-xs font-medium text-(--bbp-muted)">
                            Template Surat Pernyataan Orang Tua belum tersedia
                        </span>
                    {/if}
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="tata_tertib_file">Upload Tata Tertib (Sudah TTD)</Label>
                        <input
                            id="tata_tertib_file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            required
                            onchange={(e) => {
                                const input = e.currentTarget as HTMLInputElement;
                                form.tata_tertib_file = input.files?.[0] ?? null;
                            }}
                            class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs text-(--bbp-text) file:mr-3 file:rounded file:border-0 file:bg-[#0B3D91] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white"
                        />
                        <InputError message={form.errors.tata_tertib_file} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="surat_pernyataan_file">Upload Surat Pernyataan Orang Tua (Sudah TTD)</Label>
                        <input
                            id="surat_pernyataan_file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            required
                            onchange={(e) => {
                                const input = e.currentTarget as HTMLInputElement;
                                form.surat_pernyataan_file = input.files?.[0] ?? null;
                            }}
                            class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-2 text-xs text-(--bbp-text) file:mr-3 file:rounded file:border-0 file:bg-[#0B3D91] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white"
                        />
                        <InputError message={form.errors.surat_pernyataan_file} />
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4">
            <div class="sticky top-6 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 space-y-4">
                <h2 class="text-base font-bold text-(--bbp-navy)">Ringkasan Pendaftaran</h2>

                <div class="space-y-1.5 border-b border-(--bbp-border)/70 pb-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Kelas</span>
                        <span class="text-right font-semibold text-(--bbp-text)">
                            {selectedClass?.name ?? '-'}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">Skema</span>
                        <span class="font-medium text-(--bbp-text)">
                            {form.purchase_type === 'package'
                                ? 'Paket 1 Kelas'
                                : `Fleksibel (${clampedMeetingCount}x)`}
                        </span>
                    </div>
                </div>

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-(--bbp-muted)">
                            {form.purchase_type === 'package' && selectedClass
                                ? `Materi (${selectedClass.total_meetings}x pertemuan)`
                                : `Materi (${clampedMeetingCount}x pertemuan)`}
                        </span>
                        <span class="font-medium text-(--bbp-text) tabular-nums">
                            {formatRupiah(
                                form.purchase_type === 'package' && selectedClass
                                    ? selectedClass.package_fee
                                    : subtotal,
                            )}
                        </span>
                    </div>
                    {#if selectedClass}
                        <div class="flex justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-(--bbp-muted)">
                                Pendaftaran
                                {#if selectedClass.has_paid_in_class}
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Lunas
                                    </span>
                                {:else if hasPriorRegistration}
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Diskon 50%
                                    </span>
                                {/if}
                            </span>
                            <span class="font-medium text-(--bbp-text) tabular-nums">
                                {selectedClass.has_paid_in_class ? 'Rp 0' : formatRupiah(registrationFee)}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-(--bbp-muted)">
                                Ujian &amp; sertifikat
                                {#if selectedClass.has_paid_in_class}
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Lunas
                                    </span>
                                {/if}
                            </span>
                            <span class="font-medium text-(--bbp-text) tabular-nums">
                                {selectedClass.has_paid_in_class ? 'Rp 0' : formatRupiah(examFee)}
                            </span>
                        </div>
                    {/if}
                    {#if form.purchase_type === 'package' && selectedClass && selectedClass.discount_percent > 0}
                        <div class="flex justify-between gap-2 text-emerald-700 dark:text-emerald-400">
                            <span>Diskon Paket ({selectedClass.discount_percent}%)</span>
                            <span class="font-semibold tabular-nums">
                                -{formatRupiah(selectedClass.discount_amount)}
                            </span>
                        </div>
                    {/if}
                    {#if selectedMerchandise.length > 0}
                        <div class="border-t border-(--bbp-border)/70 pt-2 space-y-1">
                            <div class="flex justify-between gap-2">
                                <span class="font-medium text-(--bbp-navy)">Merchandise</span>
                                <span class="font-medium text-(--bbp-text) tabular-nums">
                                    {formatRupiah(merchandiseTotal)}
                                </span>
                            </div>
                            {#each selectedMerchandise as item (item.name)}
                                <div class="flex justify-between gap-2 text-xs text-(--bbp-muted)">
                                    <span>{item.name} × {item.qty}</span>
                                    <span class="tabular-nums">{formatRupiah(item.subtotal)}</span>
                                </div>
                            {/each}
                        </div>
                    {/if}

                    <div class="border-t border-(--bbp-border) pt-3 space-y-1.5">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="font-bold text-(--bbp-navy)">Total Investasi</span>
                            <div class="text-right">
                                {#if form.purchase_type === 'package' && selectedClass && selectedClass.discount_percent > 0}
                                    <p class="text-xs text-(--bbp-muted) line-through tabular-nums">
                                        {formatRupiah(selectedClass.gross_package_total + merchandiseTotal)}
                                    </p>
                                {/if}
                                <span class="text-xl font-extrabold text-[#0B3D91] tabular-nums dark:text-sky-300">
                                    {formatRupiah(totalAmount)}
                                </span>
                            </div>
                        </div>
                        {#if form.purchase_type === 'package' && selectedClass && selectedClass.discount_amount > 0}
                            <p class="rounded-md bg-emerald-50 px-2.5 py-1.5 text-center text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Anda hemat {formatRupiah(selectedClass.discount_amount)} dengan paket penuh!
                            </p>
                        {:else if form.purchase_type === 'per_meeting' && selectedClass && !selectedClass.has_paid_in_class && classTotalAmount > selectedClass.total_after_discount}
                            <p class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-center text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                Ambil paket penuh lebih hemat {formatRupiah(classTotalAmount - selectedClass.total_after_discount)}!
                            </p>
                        {/if}
                    </div>
                </div>

                <p class="text-[11px] leading-relaxed text-(--bbp-muted)">
                    Periksa kembali pendaftaran Anda. Jika sudah benar, klik <strong>Kirim Pendaftaran</strong>.
                    Belum perlu transfer sekarang — instruksi rekening tampil setelah berkas disetujui admin.
                </p>

                <Button
                    type="submit"
                    loading={form.processing}
                    loadingText="Mengirim pendaftaran..."
                    disabled={!selectedClass}
                    class="h-10 w-full bg-[#0B3D91] font-semibold text-white hover:bg-[#082E70]"
                >
                    Kirim Pendaftaran
                </Button>
            </div>
        </aside>
    </form>
</div>
