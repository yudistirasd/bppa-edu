<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Template Berkas', href: '/admin/templates' },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import FileText from '@lucide/svelte/icons/file-text';
    import Upload from '@lucide/svelte/icons/upload';
    import AppHead from '@/components/AppHead.svelte';
    import FilePreviewDialog from '@/components/FilePreviewDialog.svelte';
    import FileUploadField from '@/components/admin/FileUploadField.svelte';
    import { Button } from '@/components/ui/button';
    import { showErrorToast } from '@/lib/flash-toast';
    import { formatDateTime } from '@/lib/registration';

    interface TemplateItem {
        type: 'tata_tertib' | 'surat_pernyataan';
        label: string;
        name: string | null;
        updated_at: string | null;
        download_url: string | null;
        exists_in_public: boolean;
        public_url: string | null;
    }

    let {
        templates,
        disk = 's3',
    }: {
        templates: Record<'tata_tertib' | 'surat_pernyataan', TemplateItem>;
        disk?: string;
    } = $props();

    let tataFiles = $state<File[]>([]);
    let suratFiles = $state<File[]>([]);
    let selectedFile = $state<Record<'tata_tertib' | 'surat_pernyataan', File | null>>({
        tata_tertib: null,
        surat_pernyataan: null,
    });
    let uploadingType = $state<'tata_tertib' | 'surat_pernyataan' | null>(null);
    let fieldErrors = $state<Record<string, string | undefined>>({});

    let previewOpen = $state(false);
    let previewDoc = $state<{ title: string; fileName: string | null; url: string | null }>({
        title: 'Pratinjau Template',
        fileName: null,
        url: null,
    });

    function openPreview(item: TemplateItem) {
        const url = item.download_url ?? item.public_url;
        if (!url) return;
        previewDoc = {
            title: `Template ${item.label}`,
            fileName: item.name ?? `${item.type}.pdf`,
            url,
        };
        previewOpen = true;
    }

    function uploadTemplate(type: 'tata_tertib' | 'surat_pernyataan') {
        const file = selectedFile[type];
        if (!file) {
            fieldErrors = { ...fieldErrors, [type]: 'Pilih file PDF terlebih dahulu.' };
            return;
        }

        uploadingType = type;
        fieldErrors = { ...fieldErrors, [type]: undefined };

        router.post(
            `/admin/templates/${type}`,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    selectedFile[type] = null;
                    if (type === 'tata_tertib') {
                        tataFiles = [];
                    } else {
                        suratFiles = [];
                    }
                },
                onError: (errors) => {
                    fieldErrors = { ...fieldErrors, [type]: errors.file };
                    showErrorToast(errors, 'Gagal mengunggah template.');
                },
                onFinish: () => {
                    uploadingType = null;
                },
            },
        );
    }

    const items = $derived([templates.tata_tertib, templates.surat_pernyataan]);
</script>

<AppHead title="Template Berkas Pendaftaran" />

<div class="flex flex-1 flex-col gap-6 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Template Berkas Pendaftaran
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Kelola file PDF template Tata Tertib dan Surat Pernyataan yang diunduh peserta (disk: {disk}).
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        {#each items as item (item.type)}
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#0B3D91]/10 text-[#0B3D91] dark:bg-sky-400/15 dark:text-sky-300">
                                <FileText class="size-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-(--bbp-navy)">{item.label}</h2>
                                <p class="text-xs text-(--bbp-muted)">
                                    {#if item.updated_at}
                                        Diperbarui: {formatDateTime(item.updated_at)}
                                    {:else if item.exists_in_public}
                                        Masih memakai file lama di <code>/public/{item.type}.pdf</code>
                                    {:else}
                                        Belum ada template terunggah
                                    {/if}
                                </p>
                            </div>
                        </div>

                        {#if item.download_url}
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                Tersimpan di Storage
                            </span>
                        {:else}
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                Fallback Lokal
                            </span>
                        {/if}
                    </div>

                    {#if item.download_url || item.public_url}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2.5 text-xs">
                            <span class="truncate font-medium text-(--bbp-text)">
                                {item.name ?? `${item.type}.pdf`}
                            </span>
                            <div class="flex shrink-0 items-center gap-3">
                                <button
                                    type="button"
                                    onclick={() => openPreview(item)}
                                    class="inline-flex cursor-pointer items-center gap-1 font-semibold text-(--bbp-navy) hover:underline"
                                >
                                    <Eye class="size-3.5" aria-hidden="true" />
                                    Lihat
                                </button>
                                <a
                                    href={item.download_url ?? item.public_url ?? '#'}
                                    class="inline-flex items-center gap-1 font-semibold text-(--bbp-blue) hover:underline"
                                >
                                    <Download class="size-3.5" aria-hidden="true" />
                                    Unduh
                                </a>
                            </div>
                        </div>
                    {/if}

                    {#if item.type === 'tata_tertib'}
                        <FileUploadField
                            label="Upload Template PDF Baru"
                            hint="PDF · Maks. 10 MB · File lama otomatis diganti"
                            accept=".pdf"
                            maxSizeMb={10}
                            error={fieldErrors.tata_tertib}
                            bind:files={tataFiles}
                            onchange={(selected) => {
                                selectedFile.tata_tertib = selected[0] ?? null;
                                fieldErrors = { ...fieldErrors, tata_tertib: undefined };
                            }}
                        />
                    {:else}
                        <FileUploadField
                            label="Upload Template PDF Baru"
                            hint="PDF · Maks. 10 MB · File lama otomatis diganti"
                            accept=".pdf"
                            maxSizeMb={10}
                            error={fieldErrors.surat_pernyataan}
                            bind:files={suratFiles}
                            onchange={(selected) => {
                                selectedFile.surat_pernyataan = selected[0] ?? null;
                                fieldErrors = { ...fieldErrors, surat_pernyataan: undefined };
                            }}
                        />
                    {/if}
                </div>

                <Button
                    type="button"
                    class="w-full bg-[#0B3D91] text-white hover:bg-[#082E70]"
                    loading={uploadingType === item.type}
                    loadingText="Mengunggah..."
                    disabled={!selectedFile[item.type] || (uploadingType !== null && uploadingType !== item.type)}
                    onclick={() => uploadTemplate(item.type)}
                >
                    <Upload class="size-4" aria-hidden="true" />
                    Unggah &amp; Simpan {item.label}
                </Button>
            </section>
        {/each}
    </div>
</div>

<FilePreviewDialog
    bind:open={previewOpen}
    title={previewDoc.title}
    fileName={previewDoc.fileName}
    url={previewDoc.url}
/>
