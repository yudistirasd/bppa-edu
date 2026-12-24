<script lang="ts">
    import { Input } from '@/components/ui/input';

    const PRESET_TARGETS = [
        { value: '#timeline-gelombang', label: 'Bagian Timeline Gelombang' },
        { value: '#paket-kursus', label: 'Bagian Paket & Investasi Kursus' },
        { value: '#kurikulum-materi', label: 'Bagian Kurikulum & Materi' },
        { value: '#jadwal-kelas', label: 'Bagian Jadwal Kelas' },
        { value: '#alur-pendaftaran', label: 'Bagian Alur Pendaftaran' },
        { value: '#profil-instruktur', label: 'Bagian Profil Instruktur' },
        { value: '#fasilitas-persyaratan', label: 'Bagian Fasilitas & Persyaratan' },
        { value: '#review-peserta', label: 'Bagian Review Peserta' },
        { value: '#faq', label: 'Bagian FAQ' },
        { value: '#blog-pengumuman', label: 'Bagian Blog & Pengumuman' },
    ] as const;

    const PRESET_VALUES = new Set<string>(PRESET_TARGETS.map((item) => item.value));
    const CUSTOM_OPTION = '__custom__';

    let {
        value = $bindable(''),
    }: {
        value?: string;
    } = $props();

    let isCustomSelected = $state(false);

    const isPreset = $derived(PRESET_VALUES.has(value));
    const selectValue = $derived(
        !isCustomSelected && isPreset ? value : CUSTOM_OPTION,
    );

    function handleSelectChange(event: Event): void {
        const next = (event.currentTarget as HTMLSelectElement).value;
        if (next === CUSTOM_OPTION) {
            isCustomSelected = true;
            if (PRESET_VALUES.has(value)) {
                value = '';
            }
            return;
        }

        isCustomSelected = false;
        value = next;
    }
</script>

<div class="grid gap-2">
    <select
        value={selectValue}
        onchange={handleSelectChange}
        class="h-9 w-full rounded-md border bg-background px-3 text-sm"
    >
        <optgroup label="Bagian Halaman Landing">
            {#each PRESET_TARGETS as target (target.value)}
                <option value={target.value}>{target.label}</option>
            {/each}
        </optgroup>
        <optgroup label="Lainnya">
            <option value={CUSTOM_OPTION}>Link Kustom / URL Eksternal</option>
        </optgroup>
    </select>

    {#if selectValue === CUSTOM_OPTION}
        <Input
            bind:value
            placeholder="https://wa.me/628... atau /daftar"
        />
        <p class="text-[11px] text-muted-foreground">
            Masukkan URL lengkap (mis. <code>https://...</code>) atau path internal (mis. <code>/daftar</code>).
        </p>
    {/if}
</div>
