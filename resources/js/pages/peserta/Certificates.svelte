<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Sertifikat & Transkrip', href: '/peserta/sertifikat' },
        ],
    };
</script>

<script lang="ts">
    import Award from '@lucide/svelte/icons/award';
    import Download from '@lucide/svelte/icons/download';
    import AppHead from '@/components/AppHead.svelte';
    import { formatDateTime } from '@/lib/registration';

    interface CertificateRow {
        id: string;
        class_name: string;
        class_category: string;
        document_type: 'certificate' | 'transcript';
        document_number: string | null;
        file_name: string;
        download_url: string;
        issued_at: string | null;
    }

    let {
        certificates = [],
    }: {
        certificates?: CertificateRow[];
    } = $props();
</script>

<AppHead title="Sertifikat & Transkrip" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Sertifikat &amp; Transkrip
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Dokumen kelulusan yang telah diterbitkan admin dapat diunduh di halaman ini.
        </p>
    </div>

    {#if certificates.length === 0}
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-10 text-center text-sm text-(--bbp-muted)">
            Belum ada sertifikat atau transkrip yang diterbitkan.
        </div>
    {:else}
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each certificates as cert (cert.id)}
                <div class="flex flex-col justify-between rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-(--bbp-gold-soft) px-2.5 py-0.5 text-[11px] font-semibold text-(--bbp-gold)">
                                {cert.document_type === 'transcript' ? 'Transkrip Nilai' : 'Sertifikat'}
                            </span>
                            <Award class="size-4 text-(--bbp-navy)" aria-hidden="true" />
                        </div>
                        <h2 class="text-base font-bold text-(--bbp-text)">{cert.class_name}</h2>
                        {#if cert.document_number}
                            <p class="font-mono text-xs text-(--bbp-muted)">No: {cert.document_number}</p>
                        {/if}
                        <p class="text-xs text-(--bbp-muted)">
                            Terbit: {formatDateTime(cert.issued_at)}
                        </p>
                    </div>
                    <a
                        href={cert.download_url}
                        class="mt-4 inline-flex h-9 items-center justify-center gap-1.5 rounded-md bg-[#0B3D91] px-3 text-xs font-semibold text-white hover:bg-[#082E70]"
                    >
                        <Download class="size-3.5" aria-hidden="true" />
                        Unduh {cert.file_name}
                    </a>
                </div>
            {/each}
        </div>
    {/if}
</div>
