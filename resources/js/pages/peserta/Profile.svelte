<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Profil Peserta', href: '/peserta/profil' },
        ],
    };
</script>

<script lang="ts">
    import { onDestroy, untrack } from 'svelte';
    import { useForm } from '@inertiajs/svelte';
    import Camera from '@lucide/svelte/icons/camera';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';

    interface ProfileData {
        full_name: string;
        father_name: string;
        mother_name: string;
        parent_phone: string;
        participant_phone: string;
        address: string;
        photo_url: string | null;
        completed_at: string | null;
    }

    let {
        participantCode = null,
        email = '',
        profile,
    }: {
        participantCode?: string | null;
        email?: string;
        profile: ProfileData;
    } = $props();

    let photoPreviewUrl = $state<string | null>(null);

    const form = useForm(
        untrack(() => ({
            _method: 'put',
            full_name: profile.full_name,
            father_name: profile.father_name,
            mother_name: profile.mother_name,
            parent_phone: profile.parent_phone,
            participant_phone: profile.participant_phone,
            address: profile.address,
            photo: null as File | null,
        })),
    );

    const activePhotoUrl = $derived(photoPreviewUrl ?? profile.photo_url);

    function handlePhotoChange(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        const file = input.files?.[0] ?? null;

        if (photoPreviewUrl) {
            URL.revokeObjectURL(photoPreviewUrl);
            photoPreviewUrl = null;
        }

        form.photo = file;
        if (file) {
            photoPreviewUrl = URL.createObjectURL(file);
        }
    }

    onDestroy(() => {
        if (photoPreviewUrl) {
            URL.revokeObjectURL(photoPreviewUrl);
        }
    });

    function submit(e: SubmitEvent) {
        e.preventDefault();
        form.post('/peserta/profil', {
            forceFormData: true,
        });
    }
</script>

<AppHead title="Profil Peserta" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm">
        <span class="inline-flex rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
            Biodata Peserta
        </span>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight">
            Profil &amp; Identitas Peserta
        </h1>
        <p class="mt-1 text-sm text-slate-200">
            Lengkapi seluruh data diri di bawah sebelum memilih kelas dan mengunggah berkas pendaftaran.
        </p>
    </div>

    <div class="max-w-3xl rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 sm:p-6">
        <form onsubmit={submit} class="space-y-4">
            <div class="space-y-3 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <div class="flex aspect-3/4 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-surface)">
                        {#if activePhotoUrl}
                            <img
                                src={activePhotoUrl}
                                alt="Foto peserta untuk kartu akses"
                                class="h-full w-full object-cover"
                            />
                        {:else}
                            <div class="flex flex-col items-center gap-1 px-2 text-center text-(--bbp-muted)">
                                <Camera class="size-6 opacity-70" aria-hidden="true" />
                                <span class="text-[10px] font-medium">Foto 3x4</span>
                            </div>
                        {/if}
                    </div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <Label for="photo">
                            Foto Peserta (Untuk Kartu Akses)
                            {#if !profile.photo_url}
                                <span class="text-rose-600">*</span>
                            {/if}
                        </Label>
                        <input
                            id="photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            required={!profile.photo_url}
                            onchange={handlePhotoChange}
                            class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-2.5 py-1.5 text-xs text-(--bbp-text) file:mr-3 file:rounded file:border-0 file:bg-[#0B3D91] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white"
                        />
                        <p class="text-xs text-(--bbp-muted)">
                            Pas foto terbaru (JPG/PNG/WEBP, maks. 5 MB) yang digunakan untuk kartu akses dan kwitansi peserta.
                        </p>
                        <InputError message={form.errors.photo} />
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-md border border-dashed border-(--bbp-border) bg-(--bbp-surface) p-3 sm:flex-row sm:items-center">
                    <div class="flex shrink-0 items-center gap-3">
                        <img
                            src="/contoh_foto_profile.jpeg"
                            alt="Contoh pas foto profil peserta yang benar"
                            class="aspect-3/4 w-16 rounded-md border border-(--bbp-border) object-cover"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-(--bbp-navy)">
                            Panduan Contoh Foto Profil
                        </p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11px] text-(--bbp-muted)">
                            <li>Wajah menghadap lurus ke kamera, tampak jelas dan tidak terpotong.</li>
                            <li>Gunakan pakaian rapi (kemeja/seragam) dengan pencahayaan terang.</li>
                            <li>Latar belakang polos (disarankan biru/merah/putih) dan rasio 3x4 portrait.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="participant_code">ID Peserta (Otomatis)</Label>
                    <Input
                        id="participant_code"
                        value={participantCode ?? '-'}
                        disabled
                        class="bg-(--bbp-bg) font-mono font-semibold"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="email">Email Akun</Label>
                    <Input id="email" value={email} disabled class="bg-(--bbp-bg)" />
                </div>
            </div>

            <div class="grid gap-1.5">
                <Label for="full_name">Nama Lengkap Peserta</Label>
                <Input
                    id="full_name"
                    bind:value={form.full_name}
                    required
                    placeholder="Sesuai akta / identitas resmi"
                    class="bg-(--bbp-bg)"
                />
                <InputError message={form.errors.full_name} />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="father_name">Nama Ayah</Label>
                    <Input
                        id="father_name"
                        bind:value={form.father_name}
                        required
                        class="bg-(--bbp-bg)"
                    />
                    <InputError message={form.errors.father_name} />
                </div>
                <div class="grid gap-1.5">
                    <Label for="mother_name">Nama Ibu</Label>
                    <Input
                        id="mother_name"
                        bind:value={form.mother_name}
                        required
                        class="bg-(--bbp-bg)"
                    />
                    <InputError message={form.errors.mother_name} />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="parent_phone">No. HP Orang Tua / Wali</Label>
                    <Input
                        id="parent_phone"
                        bind:value={form.parent_phone}
                        required
                        placeholder="08xxxxxxxxxx"
                        class="bg-(--bbp-bg)"
                    />
                    <InputError message={form.errors.parent_phone} />
                </div>
                <div class="grid gap-1.5">
                    <Label for="participant_phone">No. HP Peserta</Label>
                    <Input
                        id="participant_phone"
                        bind:value={form.participant_phone}
                        required
                        placeholder="08xxxxxxxxxx"
                        class="bg-(--bbp-bg)"
                    />
                    <InputError message={form.errors.participant_phone} />
                </div>
            </div>

            <div class="grid gap-1.5">
                <Label for="address">Alamat Lengkap</Label>
                <textarea
                    id="address"
                    rows="3"
                    bind:value={form.address}
                    required
                    placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"
                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-sm text-(--bbp-text) focus-visible:border-(--bbp-blue) focus-visible:ring-2 focus-visible:ring-(--bbp-blue)/30 focus-visible:outline-none"
                ></textarea>
                <InputError message={form.errors.address} />
            </div>

            <div class="flex justify-end pt-2">
                <Button
                    type="submit"
                    loading={form.processing}
                    loadingText="Menyimpan..."
                    class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                >
                    Simpan Biodata
                </Button>
            </div>
        </form>
    </div>
</div>
