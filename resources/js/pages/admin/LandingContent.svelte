<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Konten Landing', href: '/admin/landing' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { page, router } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Plus from '@lucide/svelte/icons/plus';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Save from '@lucide/svelte/icons/save';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Upload from '@lucide/svelte/icons/upload';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import CtaTargetSelect from '@/components/admin/CtaTargetSelect.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { DatePicker } from '@/components/ui/datepicker';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { showErrorToast } from '@/lib/flash-toast';

    interface SectionRecord {
        key: string;
        payload: any;
        is_visible: boolean;
        updated_at: string | null;
    }

    let {
        sections,
    }: {
        sections: Record<string, SectionRecord>;
    } = $props();

    const sectionMeta: Array<{ key: string; label: string; desc: string }> = [
        { key: 'announcement', label: 'Announcement Bar', desc: 'Banner info & countdown di paling atas.' },
        { key: 'hero_slides', label: 'Hero & Promosi Slider', desc: 'Slide utama dan kartu promosi kanan (gambar/teks).' },
        { key: 'brand', label: 'Identitas & Brand', desc: 'Nama lembaga, tagline, moto, dan izin.' },
        { key: 'registration_steps', label: 'Alur Pendaftaran', desc: '4 langkah pendaftaran peserta.' },
        { key: 'waves', label: 'Gelombang & Timeline', desc: 'Jadwal gelombang 1, 2, 3 dan milestone.' },
        { key: 'payment_notes', label: 'Catatan Pembayaran', desc: 'Catatan di bawah kartu paket biaya.' },
        { key: 'schedule_info', label: 'Info Jadwal Reguler', desc: 'Periode, aturan 2x/minggu & catatan fleksibilitas.' },
        { key: 'facilities_requirements', label: 'Fasilitas & Persyaratan', desc: 'Daftar fasilitas peserta & syarat daftar.' },
        { key: 'instructors', label: 'Tim Instruktur', desc: 'Profil pembimbing & foto.' },
        { key: 'reviews', label: 'Review Peserta', desc: 'Mode placeholder atau daftar testimoni terbit.' },
        { key: 'faqs', label: 'FAQ', desc: 'Pertanyaan yang sering diajukan.' },
        { key: 'helpdesk', label: 'Helpdesk & Footer', desc: 'WhatsApp, email, Instagram, dan alamat.' },
    ];

    function clonePayload(value: unknown): any {
        return structuredClone($state.snapshot(value ?? {}));
    }

    let activeKey = $state('announcement');
    let activeWaveIndex = $state(0);
    let draftPayload = $state<any>(
        untrack(() => clonePayload(sections.announcement?.payload)),
    );
    let draftVisible = $state<boolean>(
        untrack(() => sections.announcement?.is_visible ?? true),
    );
    let jsonText = $state('');
    let jsonError = $state('');
    let saving = $state(false);
    let confirmOpen = $state(false);
    let pendingConfirm = $state<{
        title: string;
        description: string;
        confirmLabel?: string;
        action: () => void;
    } | null>(null);
    const errors = $derived((page.props.errors ?? {}) as Record<string, string>);
    let uploadingIndex = $state<number | null>(null);

    const structuredKeys = new Set([
        'announcement',
        'brand',
        'helpdesk',
        'hero_slides',
        'registration_steps',
        'waves',
        'faqs',
        'instructors',
        'reviews',
        'facilities_requirements',
        'payment_notes',
        'schedule_info',
    ]);

    const milestoneIconOptions: Array<{ value: string; label: string }> = [
        { value: 'user-plus', label: 'Pendaftaran (User Plus)' },
        { value: 'file-up', label: 'Unggah Berkas (File Up)' },
        { value: 'user-check', label: 'Verifikasi Akun (User Check)' },
        { value: 'calendar-days', label: 'Jadwal (Kalender)' },
        { value: 'id-card', label: 'Kartu Akses (ID Card)' },
        { value: 'play-circle', label: 'Mulai Kursus (Play)' },
        { value: 'book-open', label: 'Periode Belajar (Buku)' },
        { value: 'clipboard-check', label: 'Ujian (Clipboard)' },
        { value: 'award', label: 'Kelulusan (Penghargaan)' },
        { value: 'graduation-cap', label: 'Sertifikat (Wisuda)' },
    ];

    function normalizeInstructors(list: any): any[] {
        if (!Array.isArray(list)) return [];
        return list.map((person) => {
            const name = String(person?.name ?? '');
            const autoInitials = name
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map((part) => part[0]?.toUpperCase() ?? '')
                .join('');
            return {
                ...person,
                initials: String(person?.initials ?? '').trim() || autoInitials || 'IN',
                resume: {
                    summary: String(person?.resume?.summary ?? ''),
                    expertise: Array.isArray(person?.resume?.expertise)
                        ? person.resume.expertise.map((s: unknown) => String(s ?? '').trim()).filter(Boolean)
                        : [],
                    highlights: Array.isArray(person?.resume?.highlights)
                        ? person.resume.highlights.map((s: unknown) => String(s ?? '').trim()).filter(Boolean)
                        : [],
                },
            };
        });
    }

    function selectSection(key: string): void {
        activeKey = key;
        activeWaveIndex = 0;
        const record = sections[key];
        const cloned = clonePayload(record?.payload);
        draftPayload = key === 'instructors' ? normalizeInstructors(cloned) : cloned;
        draftVisible = record?.is_visible ?? true;
        jsonText = JSON.stringify(draftPayload, null, 2);
        jsonError = '';
    }

    function saveSection(): void {
        let payloadToSend = draftPayload;

        if (activeKey === 'instructors') {
            payloadToSend = normalizeInstructors(draftPayload);
        } else if (!structuredKeys.has(activeKey)) {
            try {
                payloadToSend = JSON.parse(jsonText);
                jsonError = '';
            } catch {
                jsonError = 'Format JSON tidak valid. Periksa tanda kutip dan kurung.';
                toast.error(jsonError);
                return;
            }
        }

        saving = true;
        router.put(
            `/admin/landing/${activeKey}`,
            {
                payload: payloadToSend,
                is_visible: draftVisible,
            },
            {
                preserveScroll: true,
                onError: (errors) => showErrorToast(errors),
                onFinish: () => {
                    saving = false;
                },
            },
        );
    }

    function requestConfirm(
        title: string,
        description: string,
        action: () => void,
        confirmLabel = 'Ya, Hapus',
    ): void {
        pendingConfirm = { title, description, confirmLabel, action };
        confirmOpen = true;
    }

    function resetSection(): void {
        requestConfirm(
            'Reset Konten ke Default?',
            'Perubahan pada section ini akan dikembalikan ke pengaturan awal.',
            () => {
                saving = true;
                router.post(
                    `/admin/landing/${activeKey}/reset`,
                    {},
                    {
                        preserveScroll: true,
                        onSuccess: () => {
                            confirmOpen = false;
                            pendingConfirm = null;
                            const updated = sections[activeKey];
                            if (updated) {
                                activeWaveIndex = 0;
                                draftPayload = clonePayload(updated.payload);
                                draftVisible = updated.is_visible;
                                jsonText = JSON.stringify(draftPayload, null, 2);
                            }
                        },
                        onError: (errors) => showErrorToast(errors, 'Gagal mereset konten section.'),
                        onFinish: () => {
                            saving = false;
                        },
                    },
                );
            },
            'Ya, Reset',
        );
    }

    async function uploadMedia(event: Event, onUploaded: (url: string) => void, idx: number): Promise<void> {
        const input = event.target as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) return;

        uploadingIndex = idx;
        const formData = new FormData();
        formData.append('image', file);

        const xsrfCookie = document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];
        const csrfMeta =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        const headers: Record<string, string> = {
            Accept: 'application/json',
        };
        if (xsrfCookie) {
            headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
        } else if (csrfMeta) {
            headers['X-CSRF-TOKEN'] = csrfMeta;
        }

        try {
            const response = await fetch('/admin/landing/media', {
                method: 'POST',
                credentials: 'same-origin',
                headers,
                body: formData,
            });
            if (response.ok) {
                const data = (await response.json()) as { url: string };
                onUploaded(data.url);
                toast.success('Gambar berhasil diunggah.');
            } else {
                toast.error('Gagal mengunggah gambar.');
            }
        } catch {
            toast.error('Terjadi kesalahan saat mengunggah gambar.');
        } finally {
            uploadingIndex = null;
            input.value = '';
        }
    }
</script>

<AppHead title="Konten Landing Page" />

<div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Konten Landing Page</h1>
            <p class="text-sm text-muted-foreground">
                Atur teks, promosi slider, gambar publik, dan visibilitas tiap section landing page.
            </p>
        </div>
        <a
            href="/"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-10 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-accent"
        >
            <ExternalLink class="size-4" />
            Lihat Landing Page
        </a>
    </div>

    {#if page.props.flash?.success}
        <div class="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm font-medium text-green-700 dark:text-green-300">
            {page.props.flash.success}
        </div>
    {/if}

    <div class="grid gap-6 lg:grid-cols-12">
        <aside class="space-y-1.5 lg:col-span-4">
            {#each sectionMeta as item (item.key)}
                {@const isCurrent = activeKey === item.key}
                {@const visible = sections[item.key]?.is_visible ?? true}
                <button
                    type="button"
                    onclick={() => selectSection(item.key)}
                    class="flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border p-3 text-left transition-colors {isCurrent
                        ? 'border-primary bg-primary/5'
                        : 'border-border bg-card hover:bg-accent/50'}"
                >
                    <div>
                        <p class="text-sm font-semibold">{item.label}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">{item.desc}</p>
                    </div>
                    <span
                        class="shrink-0 rounded px-2 py-0.5 text-[11px] font-medium {visible
                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                            : 'bg-muted text-muted-foreground'}"
                    >
                        {visible ? 'Tampil' : 'Sembunyi'}
                    </span>
                </button>
            {/each}
        </aside>

        <div class="rounded-xl border bg-card p-5 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                <div>
                    <h2 class="text-lg font-bold">
                        {sectionMeta.find((s) => s.key === activeKey)?.label}
                    </h2>
                    <p class="text-xs text-muted-foreground">Key: {activeKey}</p>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                    <input type="checkbox" bind:checked={draftVisible} class="size-4 rounded" />
                    Tampilkan di Landing
                </label>
            </div>

            <div class="mt-5 space-y-5">
                {#if activeKey === 'announcement'}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Badge</Label>
                            <Input bind:value={draftPayload.badge} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Target Countdown (24 Jam)</Label>
                            <DatePicker
                                mode="datetime"
                                value={draftPayload.targetIsoDate}
                                placeholder="Pilih tanggal & jam target..."
                                onChange={(val) => {
                                    draftPayload.targetIsoDate = val;
                                }}
                            />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Teks Pengumuman</Label>
                        <Input bind:value={draftPayload.text} />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Teks Tombol CTA</Label>
                            <Input bind:value={draftPayload.ctaLabel} placeholder="Lihat Timeline" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Tujuan Tombol CTA</Label>
                            <CtaTargetSelect bind:value={draftPayload.ctaHref} />
                        </div>
                    </div>
                {:else if activeKey === 'brand'}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Nama Singkat</Label>
                            <Input bind:value={draftPayload.shortName} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Nama Lengkap</Label>
                            <Input bind:value={draftPayload.name} />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Subtitle</Label>
                        <Input bind:value={draftPayload.subtitle} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Tagline</Label>
                        <Input bind:value={draftPayload.tagline} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Moto</Label>
                        <Input bind:value={draftPayload.motto} />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label>Nomor Ijin</Label>
                            <Input bind:value={draftPayload.permitNumber} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Garansi</Label>
                            <Input bind:value={draftPayload.guarantee} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Minimal Usia</Label>
                            <Input bind:value={draftPayload.minAge} />
                        </div>
                    </div>
                {:else if activeKey === 'helpdesk'}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Jam Layanan</Label>
                            <Input bind:value={draftPayload.hours} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Nomor Telepon Tampil</Label>
                            <Input bind:value={draftPayload.phoneDisplay} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>URL WhatsApp</Label>
                            <Input bind:value={draftPayload.whatsappUrl} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Email</Label>
                            <Input bind:value={draftPayload.email} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Instagram Handle</Label>
                            <Input bind:value={draftPayload.instagramHandle} />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Instagram URL</Label>
                            <Input bind:value={draftPayload.instagramUrl} />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Alamat Lengkap</Label>
                        <textarea
                            bind:value={draftPayload.address}
                            rows="3"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        ></textarea>
                    </div>
                {:else if activeKey === 'schedule_info'}
                    <div class="grid gap-1.5">
                        <Label>Periode Jadwal</Label>
                        <Input bind:value={draftPayload.period} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Keterangan Wajib</Label>
                        <Input bind:value={draftPayload.requirement} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Catatan Fleksibilitas</Label>
                        <textarea
                            bind:value={draftPayload.flexibilityNote}
                            rows="3"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        ></textarea>
                    </div>
                {:else if activeKey === 'payment_notes'}
                    <div class="space-y-3">
                        {#each draftPayload as _, idx (idx)}
                            <div class="flex gap-2">
                                <Input bind:value={draftPayload[idx]} />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    onclick={() => {
                                        requestConfirm('Hapus Catatan Ini?', 'Catatan yang dihapus akan hilang dari daftar.', () => {
                                            draftPayload = draftPayload.filter((__: unknown, i: number) => i !== idx);
                                        });
                                    }}
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        {/each}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => {
                                draftPayload = [...draftPayload, 'Catatan baru'];
                            }}
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah Catatan
                        </Button>
                    </div>
                {:else if activeKey === 'facilities_requirements'}
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="space-y-2">
                            <Label>Fasilitas Peserta (1 baris per item)</Label>
                            <textarea
                                value={(draftPayload.facilities ?? []).join('\n')}
                                oninput={(e) => {
                                    draftPayload.facilities = (e.target as HTMLTextAreaElement).value
                                        .split('\n')
                                        .map((s) => s.trim())
                                        .filter(Boolean);
                                }}
                                rows="7"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label>Persyaratan (1 baris per item)</Label>
                            <textarea
                                value={(draftPayload.requirements ?? []).join('\n')}
                                oninput={(e) => {
                                    draftPayload.requirements = (e.target as HTMLTextAreaElement).value
                                        .split('\n')
                                        .map((s) => s.trim())
                                        .filter(Boolean);
                                }}
                                rows="7"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            ></textarea>
                        </div>
                    </div>
                {:else if activeKey === 'hero_slides'}
                    <div class="space-y-5">
                        {#each draftPayload as slide, idx (slide.id)}
                            <div class="space-y-3 rounded-lg border p-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-bold">Slide #{idx + 1}</span>
                                    {#if draftPayload.length > 1}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => {
                                                requestConfirm(
                                                    'Hapus Slide Ini?',
                                                    `Slide "${slide.headline || `#${idx + 1}`}" akan dihapus dari daftar.`,
                                                    () => {
                                                        draftPayload = draftPayload.filter((_: unknown, i: number) => i !== idx);
                                                    },
                                                );
                                            }}
                                        >
                                            <Trash2 class="size-4 text-destructive" />
                                        </Button>
                                    {/if}
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="grid gap-1">
                                        <Label>Tag Slider</Label>
                                        <Input bind:value={slide.tag} />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Headline Slider</Label>
                                        <Input bind:value={slide.headline} />
                                    </div>
                                </div>
                                <div class="grid gap-1">
                                    <Label>Subtext Slider</Label>
                                    <Input bind:value={slide.subtext} />
                                </div>
                                <div class="grid gap-3 border-t pt-3 sm:grid-cols-3">
                                    <div class="grid gap-1">
                                        <Label>Promo Eyebrow</Label>
                                        <Input bind:value={slide.promo.eyebrow} />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Promo Title</Label>
                                        <Input bind:value={slide.promo.title} />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Promo Badge</Label>
                                        <Input bind:value={slide.promo.badge} />
                                    </div>
                                </div>
                                <div class="grid gap-1">
                                    <Label>Promo Deskripsi</Label>
                                    <Input bind:value={slide.promo.description} />
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="grid gap-1">
                                        <Label>URL Gambar Promo (opsional)</Label>
                                        <div class="flex gap-2">
                                            <Input
                                                bind:value={slide.promo.image}
                                                placeholder="Kosongkan untuk mode teks saja"
                                            />
                                            <label class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-md border px-3 text-xs font-medium hover:bg-accent">
                                                <Upload class="size-3.5" />
                                                {uploadingIndex === idx ? '...' : 'Upload'}
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    class="hidden"
                                                    onchange={(e) =>
                                                        uploadMedia(
                                                            e,
                                                            (url) => {
                                                                slide.promo.image = url;
                                                            },
                                                            idx,
                                                        )}
                                                />
                                            </label>
                                        </div>
                                        {#if slide.promo.image}
                                            <div class="mt-2 overflow-hidden rounded-md border bg-muted/30">
                                                <img
                                                    src={slide.promo.image}
                                                    alt={slide.promo.title || `Preview promo ${idx + 1}`}
                                                    class="h-32 w-full object-cover"
                                                />
                                            </div>
                                        {/if}
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div class="grid gap-1">
                                            <Label>Teks Tombol CTA</Label>
                                            <Input bind:value={slide.promo.ctaLabel} placeholder="Lihat Paket & Biaya" />
                                        </div>
                                        <div class="grid gap-1">
                                            <Label>Tujuan Tombol CTA</Label>
                                            <CtaTargetSelect bind:value={slide.promo.ctaHref} />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        {/each}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => {
                                draftPayload = [
                                    ...draftPayload,
                                    {
                                        id: `slide-${Date.now()}`,
                                        tag: 'Program Baru',
                                        headline: 'Judul Sorotan Program',
                                        subtext: 'Deskripsi singkat sorotan.',
                                        promo: {
                                            eyebrow: 'Promo',
                                            title: 'Judul Promo',
                                            badge: 'Baru',
                                            image: '',
                                            description: 'Deskripsi promosi.',
                                            ctaLabel: 'Lihat Paket',
                                            ctaHref: '#paket-kursus',
                                        },
                                    },
                                ];
                            }}
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah Slide
                        </Button>
                    </div>
                {:else if activeKey === 'instructors'}
                    <div class="space-y-4">
                        {#each draftPayload as person, idx (person.id)}
                            <div class="space-y-4 rounded-lg border p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold uppercase text-muted-foreground">
                                        Instruktur #{idx + 1}
                                    </span>
                                    {#if draftPayload.length > 1}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => {
                                                requestConfirm(
                                                    'Hapus Instruktur Ini?',
                                                    `Profil "${person.name || `Instruktur #${idx + 1}`}" akan dihapus dari daftar.`,
                                                    () => {
                                                        draftPayload = draftPayload.filter((_: unknown, i: number) => i !== idx);
                                                    },
                                                );
                                            }}
                                        >
                                            <Trash2 class="size-4 text-destructive" />
                                        </Button>
                                    {/if}
                                </div>

                                <div class="grid gap-3 sm:grid-cols-4">
                                    <div class="grid gap-1 sm:col-span-2">
                                        <Label>Nama Lengkap &amp; Gelar</Label>
                                        <Input bind:value={person.name} placeholder="Soni Ahrofi, S.Kom., M.Pd." />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Inisial</Label>
                                        <Input bind:value={person.initials} placeholder="SA" maxlength={4} />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Kredensial</Label>
                                        <Input bind:value={person.credential} placeholder="NUPTK / Sertifikasi" />
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="grid gap-1">
                                        <Label>Peran / Jabatan</Label>
                                        <Input bind:value={person.role} placeholder="Pimpinan Lembaga & Pembimbing" />
                                    </div>
                                    <div class="grid gap-1">
                                        <Label>Fokus Bidang</Label>
                                        <Input bind:value={person.focus} placeholder="Kurikulum Terpadu & Evaluasi Kompetensi" />
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label>Foto Profil (opsional)</Label>
                                    <div class="flex flex-wrap items-center gap-4">
                                        {#if person.photo}
                                            <img
                                                src={person.photo}
                                                alt={person.name || `Foto profil ${idx + 1}`}
                                                class="size-16 rounded-full border bg-muted object-cover object-top"
                                            />
                                        {:else}
                                            <div class="flex size-16 shrink-0 items-center justify-center rounded-full border bg-primary/10 text-base font-bold text-primary">
                                                {person.initials || 'IN'}
                                            </div>
                                        {/if}

                                        <div class="flex flex-wrap items-center gap-2">
                                            <label class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border bg-background px-3 text-xs font-medium hover:bg-accent">
                                                <Upload class="size-3.5" />
                                                {uploadingIndex === idx
                                                    ? 'Mengunggah...'
                                                    : person.photo
                                                      ? 'Ganti Foto'
                                                      : 'Upload Foto'}
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    class="hidden"
                                                    onchange={(e) =>
                                                        uploadMedia(
                                                            e,
                                                            (url) => {
                                                                person.photo = url;
                                                            },
                                                            idx,
                                                        )}
                                                />
                                            </label>

                                            {#if person.photo}
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    class="text-destructive hover:text-destructive"
                                                    onclick={() => {
                                                        requestConfirm(
                                                            'Hapus Foto Profil?',
                                                            'Foto profil akan dihapus dan tampilan akan menggunakan inisial.',
                                                            () => {
                                                                person.photo = null;
                                                            },
                                                        );
                                                    }}
                                                >
                                                    <Trash2 class="mr-1.5 size-3.5" />
                                                    Hapus Foto
                                                </Button>
                                            {/if}
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-3 rounded-md border bg-muted/30 p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">
                                        CV Ringkas (Tampil saat klik "Lihat Profile")
                                    </p>
                                    <div class="grid gap-1">
                                        <Label class="text-xs">Ringkasan Profil</Label>
                                        <textarea
                                            value={person.resume?.summary ?? ''}
                                            oninput={(e) => {
                                                person.resume = {
                                                    summary: (e.currentTarget as HTMLTextAreaElement).value,
                                                    expertise: person.resume?.expertise ?? [],
                                                    highlights: person.resume?.highlights ?? [],
                                                };
                                            }}
                                            rows="3"
                                            placeholder="Deskripsi singkat pengalaman, peran, dan tanggung jawab..."
                                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        ></textarea>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div class="grid gap-1">
                                            <Label class="text-xs">Bidang Keahlian (1 baris per poin)</Label>
                                            <textarea
                                                value={(person.resume?.expertise ?? []).join('\n')}
                                                oninput={(e) => {
                                                    const lines = (e.currentTarget as HTMLTextAreaElement).value.split('\n');
                                                    person.resume = {
                                                        summary: person.resume?.summary ?? '',
                                                        expertise: lines,
                                                        highlights: person.resume?.highlights ?? [],
                                                    };
                                                }}
                                                rows="4"
                                                placeholder="Contoh:&#10;Manajemen Kurikulum Digital&#10;Evaluasi Kompetensi Praktik"
                                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                            ></textarea>
                                        </div>
                                        <div class="grid gap-1">
                                            <Label class="text-xs">Riwayat Pekerjaan &amp; Pencapaian (1 baris per poin)</Label>
                                            <textarea
                                                value={(person.resume?.highlights ?? []).join('\n')}
                                                oninput={(e) => {
                                                    const lines = (e.currentTarget as HTMLTextAreaElement).value.split('\n');
                                                    person.resume = {
                                                        summary: person.resume?.summary ?? '',
                                                        expertise: person.resume?.expertise ?? [],
                                                        highlights: lines,
                                                    };
                                                }}
                                                rows="4"
                                                placeholder="Contoh:&#10;2020 - Sekarang: Pimpinan BBP Academy&#10;NUPTK Terdaftar: 1248775676130193"
                                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                            ></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        {/each}

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => {
                                draftPayload = [
                                    ...draftPayload,
                                    {
                                        id: `instruktur-${Date.now()}`,
                                        initials: 'IN',
                                        photo: null,
                                        name: '',
                                        role: '',
                                        credential: '',
                                        focus: '',
                                        resume: {
                                            summary: '',
                                            expertise: [],
                                            highlights: [],
                                        },
                                    },
                                ];
                            }}
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah Instruktur
                        </Button>
                    </div>
                {:else if activeKey === 'reviews'}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label>Mode Tampilan</Label>
                            <select
                                bind:value={draftPayload.mode}
                                class="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="placeholder">Placeholder (Menunggu Data Asli)</option>
                                <option value="published">Tampilkan Daftar Testimoni</option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Badge</Label>
                            <Input bind:value={draftPayload.badge} />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Judul</Label>
                        <Input bind:value={draftPayload.headline} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Deskripsi</Label>
                        <textarea
                            bind:value={draftPayload.description}
                            rows="2"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        ></textarea>
                    </div>
                    {#if draftPayload.mode === 'published'}
                        <div class="space-y-3 border-t pt-4">
                            <Label>Daftar Testimoni</Label>
                            {#each draftPayload.items as rev, idx (rev.id)}
                                <div class="space-y-2 rounded-lg border p-3">
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        <Input bind:value={rev.author} placeholder="Nama" />
                                        <Input bind:value={rev.role} placeholder="Orang Tua / Peserta" />
                                    </div>
                                    <div class="flex gap-2">
                                        <Input bind:value={rev.quote} placeholder="Ulasan..." />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            onclick={() => {
                                                requestConfirm(
                                                    'Hapus Ulasan Ini?',
                                                    `Ulasan dari "${rev.author || 'Peserta'}" akan dihapus.`,
                                                    () => {
                                                        draftPayload.items = draftPayload.items.filter((_: unknown, i: number) => i !== idx);
                                                    },
                                                );
                                            }}
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </div>
                                </div>
                            {/each}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onclick={() => {
                                    draftPayload.items = [
                                        ...(draftPayload.items ?? []),
                                        { id: `rev-${Date.now()}`, author: '', role: 'Wali Murid', quote: '' },
                                    ];
                                }}
                            >
                                <Plus class="mr-1.5 size-4" /> Tambah Testimoni
                            </Button>
                        </div>
                    {/if}
                {:else if activeKey === 'registration_steps'}
                    <div class="space-y-4">
                        {#each draftPayload as item, idx (idx)}
                            <div class="space-y-3 rounded-lg border p-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-bold">
                                        Tahap {item.step || String(idx + 1).padStart(2, '0')}
                                    </span>
                                    {#if draftPayload.length > 1}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => {
                                                requestConfirm(
                                                    'Hapus Tahap Ini?',
                                                    `Tahap "${item.title || `#${idx + 1}`}" akan dihapus dari alur pendaftaran.`,
                                                    () => {
                                                        draftPayload = draftPayload.filter((_: unknown, i: number) => i !== idx);
                                                    },
                                                );
                                            }}
                                        >
                                            <Trash2 class="size-4 text-destructive" />
                                        </Button>
                                    {/if}
                                </div>
                                <div class="grid gap-3 sm:grid-cols-4">
                                    <div class="grid gap-1">
                                        <Label>Nomor Tahap</Label>
                                        <Input bind:value={item.step} placeholder="01" />
                                    </div>
                                    <div class="grid gap-1 sm:col-span-3">
                                        <Label>Judul Tahap</Label>
                                        <Input bind:value={item.title} placeholder="Daftar" />
                                    </div>
                                </div>
                                <div class="grid gap-1">
                                    <Label>Deskripsi</Label>
                                    <textarea
                                        bind:value={item.description}
                                        rows="2"
                                        placeholder="Penjelasan singkat tahapan pendaftaran..."
                                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    ></textarea>
                                </div>
                            </div>
                        {/each}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => {
                                draftPayload = [
                                    ...draftPayload,
                                    {
                                        step: String(draftPayload.length + 1).padStart(2, '0'),
                                        title: '',
                                        description: '',
                                    },
                                ];
                            }}
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah Tahap
                        </Button>
                    </div>
                {:else if activeKey === 'waves'}
                    {@const currentWaveIdx = Math.min(activeWaveIndex, Math.max(0, draftPayload.length - 1))}
                    {@const activeWave = draftPayload[currentWaveIdx]}
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-center gap-2">
                            {#each draftPayload as wave, wIdx (wave.id)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeWaveIndex = wIdx;
                                    }}
                                    class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm font-medium transition-colors {currentWaveIdx === wIdx
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'bg-background hover:bg-accent'}"
                                >
                                    <span>{wave.name || `Gelombang ${wIdx + 1}`}</span>
                                    <span
                                        class="rounded px-1.5 py-0.5 text-xs {currentWaveIdx === wIdx
                                            ? 'bg-primary-foreground/20 text-primary-foreground'
                                            : 'bg-muted text-muted-foreground'}"
                                    >
                                        {wave.status}
                                    </span>
                                </button>
                            {/each}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onclick={() => {
                                    const nextNum = draftPayload.length + 1;
                                    draftPayload = [
                                        ...draftPayload,
                                        {
                                            id: `gelombang-${Date.now()}`,
                                            name: `Gelombang ${nextNum}`,
                                            status: 'Segera',
                                            period: '',
                                            quotaNote: 'Kuota: 20 peserta',
                                            milestones: [
                                                {
                                                    stage: 'Pendaftaran Online',
                                                    date: '',
                                                    detail: '',
                                                    icon: 'user-plus',
                                                    status: 'upcoming',
                                                },
                                            ],
                                        },
                                    ];
                                    activeWaveIndex = draftPayload.length - 1;
                                }}
                            >
                                <Plus class="mr-1.5 size-4" /> Tambah Gelombang
                            </Button>
                        </div>

                        {#if activeWave}
                            <div class="space-y-4 rounded-lg border p-4">
                                <div class="flex items-center justify-between border-b pb-3">
                                    <span class="text-sm font-bold">
                                        Pengaturan {activeWave.name || `Gelombang ${currentWaveIdx + 1}`}
                                    </span>
                                    {#if draftPayload.length > 1}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => {
                                                requestConfirm(
                                                    'Hapus Gelombang Ini?',
                                                    `Gelombang "${activeWave.name || `#${currentWaveIdx + 1}`}" beserta seluruh tahapannya akan dihapus.`,
                                                    () => {
                                                        draftPayload = draftPayload.filter((_: unknown, i: number) => i !== currentWaveIdx);
                                                        activeWaveIndex = Math.max(0, currentWaveIdx - 1);
                                                    },
                                                );
                                            }}
                                        >
                                            <Trash2 class="mr-1.5 size-4 text-destructive" />
                                            Hapus Gelombang
                                        </Button>
                                    {/if}
                                </div>

                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div class="grid min-w-0 gap-1">
                                        <Label>Nama Gelombang</Label>
                                        <Input bind:value={activeWave.name} placeholder="Gelombang 1" />
                                    </div>
                                    <div class="grid min-w-0 gap-1">
                                        <Label>Status</Label>
                                        <select
                                            bind:value={activeWave.status}
                                            class="h-9 w-full min-w-0 rounded-md border bg-background px-3 text-sm"
                                        >
                                            <option value="Dibuka">Dibuka</option>
                                            <option value="Segera">Segera</option>
                                            <option value="Selesai">Selesai</option>
                                        </select>
                                    </div>
                                    <div class="grid min-w-0 gap-1">
                                        <Label>Catatan Kuota</Label>
                                        <Input bind:value={activeWave.quotaNote} placeholder="Kuota: 20 peserta" />
                                    </div>
                                </div>
                                <div class="grid gap-1">
                                    <Label>Periode Gelombang</Label>
                                    <DatePicker
                                        mode="range"
                                        value={activeWave.period}
                                        placeholder="Pilih rentang periode gelombang..."
                                        onChange={(val) => {
                                            activeWave.period = val;
                                        }}
                                    />
                                </div>

                                <div class="space-y-3 border-t pt-4">
                                    <div class="flex items-center justify-between">
                                        <Label class="text-sm font-semibold">Tahapan Timeline</Label>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onclick={() => {
                                                activeWave.milestones = [
                                                    ...(activeWave.milestones ?? []),
                                                    {
                                                        stage: '',
                                                        date: '',
                                                        detail: '',
                                                        icon: 'calendar-days',
                                                        status: 'upcoming',
                                                    },
                                                ];
                                            }}
                                        >
                                            <Plus class="mr-1.5 size-4" /> Tambah Tahapan
                                        </Button>
                                    </div>

                                    {#each activeWave.milestones as milestone, mIdx (mIdx)}
                                        <div class="space-y-3 rounded-lg border bg-muted/20 p-3">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-bold text-muted-foreground">
                                                    Tahapan #{mIdx + 1}
                                                </span>
                                                {#if activeWave.milestones.length > 1}
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        class="size-7"
                                                        onclick={() => {
                                                            requestConfirm(
                                                                'Hapus Tahapan Ini?',
                                                                `Tahapan "${milestone.stage || `#${mIdx + 1}`}" akan dihapus dari gelombang ini.`,
                                                                () => {
                                                                    activeWave.milestones = activeWave.milestones.filter(
                                                                        (_: unknown, i: number) => i !== mIdx,
                                                                    );
                                                                },
                                                            );
                                                        }}
                                                    >
                                                        <Trash2 class="size-3.5 text-destructive" />
                                                    </Button>
                                                {/if}
                                            </div>
                                            <div class="grid gap-3 sm:grid-cols-3">
                                                <div class="grid min-w-0 gap-1">
                                                    <Label class="text-xs">Nama Tahapan</Label>
                                                    <Input bind:value={milestone.stage} placeholder="Pendaftaran Online" />
                                                </div>
                                                <div class="grid min-w-0 gap-1">
                                                    <Label class="text-xs">Status</Label>
                                                    <select
                                                        bind:value={milestone.status}
                                                        class="h-9 w-full min-w-0 rounded-md border bg-background px-3 text-sm"
                                                    >
                                                        <option value="upcoming">Terjadwal</option>
                                                        <option value="active">Berjalan</option>
                                                        <option value="completed">Selesai</option>
                                                    </select>
                                                </div>
                                                <div class="grid min-w-0 gap-1">
                                                    <Label class="text-xs">Ikon</Label>
                                                    <select
                                                        bind:value={milestone.icon}
                                                        class="h-9 w-full min-w-0 rounded-md border bg-background px-3 text-sm"
                                                    >
                                                        {#each milestoneIconOptions as opt (opt.value)}
                                                            <option value={opt.value}>{opt.label}</option>
                                                        {/each}
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <div class="grid min-w-0 gap-1">
                                                    <Label class="text-xs">Tanggal</Label>
                                                    <DatePicker
                                                        mode="range"
                                                        value={milestone.date}
                                                        placeholder="Pilih tanggal / rentang..."
                                                        onChange={(val) => {
                                                            milestone.date = val;
                                                        }}
                                                    />
                                                </div>
                                                <div class="grid min-w-0 gap-1">
                                                    <Label class="text-xs">Keterangan</Label>
                                                    <Input
                                                        bind:value={milestone.detail}
                                                        placeholder="Pembuatan akun peserta di website resmi."
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    {/each}
                                </div>
                            </div>
                        {/if}
                    </div>
                {:else if activeKey === 'faqs'}
                    <div class="space-y-4">
                        {#each draftPayload as faq, idx (faq.id)}
                            <div class="space-y-2 rounded-lg border p-3">
                                <div class="flex gap-2">
                                    <Input bind:value={faq.question} placeholder="Pertanyaan" />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onclick={() => {
                                            requestConfirm(
                                                'Hapus FAQ Ini?',
                                                `Pertanyaan "${faq.question || `#${idx + 1}`}" akan dihapus.`,
                                                () => {
                                                    draftPayload = draftPayload.filter((_: unknown, i: number) => i !== idx);
                                                },
                                            );
                                        }}
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                                <textarea
                                    bind:value={faq.answer}
                                    rows="2"
                                    placeholder="Jawaban"
                                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                ></textarea>
                            </div>
                        {/each}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => {
                                draftPayload = [
                                    ...draftPayload,
                                    { id: `faq-${Date.now()}`, question: '', answer: '' },
                                ];
                            }}
                        >
                            <Plus class="mr-1.5 size-4" /> Tambah FAQ
                        </Button>
                    </div>
                {:else}
                    <div class="grid gap-2">
                        <Label>Editor Data JSON ({activeKey})</Label>
                        <textarea
                            bind:value={jsonText}
                            rows="16"
                            class="w-full rounded-md border bg-background p-3 font-mono text-xs"
                        ></textarea>
                        {#if jsonError}
                            <p class="text-xs font-medium text-destructive">{jsonError}</p>
                        {/if}
                    </div>
                {/if}
            </div>

            <InputError class="mt-3" message={errors.payload ?? errors.is_visible} />

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                <Button type="button" variant="outline" onclick={resetSection} disabled={saving}>
                    <RotateCcw class="mr-1.5 size-4" />
                    Reset Default
                </Button>
                <Button type="button" onclick={saveSection} disabled={saving}>
                    <Save class="mr-1.5 size-4" />
                    {saving ? 'Menyimpan...' : 'Simpan Perubahan'}
                </Button>
            </div>
        </div>
    </div>
</div>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title={pendingConfirm?.title}
    description={pendingConfirm?.description}
    confirmLabel={pendingConfirm?.confirmLabel}
    loading={saving}
    onConfirm={() => {
        if (!pendingConfirm) return;
        const action = pendingConfirm.action;
        if (pendingConfirm.confirmLabel !== 'Ya, Reset') {
            confirmOpen = false;
            pendingConfirm = null;
        }
        action();
    }}
/>
