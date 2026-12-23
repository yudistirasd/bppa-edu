<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Profil Peserta', href: '/peserta/profil' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { useForm } from '@inertiajs/svelte';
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

    const form = useForm(
        untrack(() => ({
            full_name: profile.full_name,
            father_name: profile.father_name,
            mother_name: profile.mother_name,
            parent_phone: profile.parent_phone,
            participant_phone: profile.participant_phone,
            address: profile.address,
        })),
    );

    function submit(e: SubmitEvent) {
        e.preventDefault();
        form.put('/peserta/profil');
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
                    disabled={form.processing}
                    class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                >
                    {#if form.processing}<Spinner />{/if}
                    Simpan Biodata
                </Button>
            </div>
        </form>
    </div>
</div>
