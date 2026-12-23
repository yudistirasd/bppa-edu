<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Kelas Saya', href: '/peserta/kelas' },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Lock from '@lucide/svelte/icons/lock';
    import LockOpen from '@lucide/svelte/icons/lock-open';
    import AppHead from '@/components/AppHead.svelte';

    interface ClassAccessRow {
        id: string;
        slug: string;
        name: string;
        category: string;
        summary: string;
        cover_url: string | null;
        total_meetings: number;
        materials_count: number;
        unlocked_count: number;
        completed_count: number;
        access_state: 'locked' | 'partial' | 'unlocked';
    }

    let {
        classes = [],
    }: {
        classes?: ClassAccessRow[];
    } = $props();
</script>

<AppHead title="Kelas Saya" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Kelas Saya
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Semua kelas ditampilkan di sini. Kelas atau pertemuan yang belum lunas akan terkunci hingga pembayaran diverifikasi admin.
        </p>
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        {#each classes as cls (cls.id)}
            {@const isLocked = cls.access_state === 'locked'}
            {@const totalCount = cls.materials_count || cls.total_meetings}
            <article
                class="group flex flex-col overflow-hidden rounded-2xl border border-(--bbp-border) shadow-xs transition-all duration-200 {isLocked
                    ? 'bg-(--bbp-surface)/60 opacity-90'
                    : 'bg-(--bbp-surface) hover:-translate-y-0.5 hover:border-(--bbp-blue) hover:shadow-md'}"
            >
                <div class="relative aspect-1055/1491 w-full overflow-hidden bg-[#072963]">
                    {#if cls.cover_url}
                        <img
                            src={cls.cover_url}
                            alt={`Cover ${cls.name}`}
                            class="h-full w-full object-contain object-center transition-transform duration-300 {isLocked
                                ? 'grayscale-[35%]'
                                : 'group-hover:scale-[1.02]'}"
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
                        {#if isLocked}
                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-900/90 px-2.5 py-1 text-[11px] font-semibold text-white">
                                <Lock class="size-3" aria-hidden="true" />
                                Terkunci
                            </span>
                        {:else if cls.access_state === 'partial'}
                            <span class="inline-flex items-center gap-1 rounded-md bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-slate-950">
                                <LockOpen class="size-3" aria-hidden="true" />
                                {cls.unlocked_count}/{totalCount} Dibeli
                            </span>
                        {:else}
                            <span class="inline-flex items-center gap-1 rounded-md bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white">
                                <LockOpen class="size-3" aria-hidden="true" />
                                Terbuka Penuh
                            </span>
                        {/if}
                    </div>

                    <div class="absolute right-3 bottom-3 left-3 flex items-center justify-between gap-2 text-[11px] font-semibold text-white">
                        <span class="inline-flex items-center gap-1 rounded-md bg-[#0B3D91]/90 px-2.5 py-1">
                            <BookOpen class="size-3.5" aria-hidden="true" />
                            {totalCount} Pertemuan
                        </span>
                        {#if !isLocked}
                            <span class="rounded-md bg-slate-950/75 px-2.5 py-1">
                                Progres: {cls.completed_count}/{totalCount}
                            </span>
                        {/if}
                    </div>
                </div>

                <div class="flex flex-1 flex-col justify-between p-5">
                    <div class="space-y-1.5">
                        <h2 class="text-lg font-bold text-(--bbp-text)">{cls.name}</h2>
                        <p class="line-clamp-2 text-xs leading-relaxed text-(--bbp-muted)">{cls.summary}</p>
                        <p class="pt-1 text-xs font-medium text-(--bbp-navy)">
                            {cls.unlocked_count} dari {totalCount} pertemuan dibeli · {cls.completed_count} selesai
                        </p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Link
                            href={`/peserta/kelas/${cls.id}`}
                            class="inline-flex h-9 items-center justify-center rounded-md px-3.5 text-sm font-semibold {isLocked
                                ? 'border border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-muted) hover:text-(--bbp-text)'
                                : 'bg-[#0B3D91] text-white hover:bg-[#082E70]'}"
                        >
                            {isLocked ? 'Lihat Daftar Pertemuan' : 'Buka Materi'}
                        </Link>
                        {#if cls.access_state !== 'unlocked'}
                            <Link
                                href="/peserta/pendaftaran/baru"
                                class="inline-flex h-9 items-center justify-center rounded-md border border-(--bbp-blue) px-3.5 text-sm font-semibold text-(--bbp-blue) hover:bg-(--bbp-blue)/5"
                            >
                                {isLocked ? 'Daftar Kelas' : 'Buka Lanjutan'}
                            </Link>
                        {/if}
                    </div>
                </div>
            </article>
        {/each}
    </div>
</div>
