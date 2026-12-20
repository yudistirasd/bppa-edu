<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Check from '@lucide/svelte/icons/check';
    import Users from '@lucide/svelte/icons/users';
    import type { CoursePackage } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { login } from '@/routes';

    let {
        pkg,
    }: {
        pkg: CoursePackage;
    } = $props();
</script>

<article
    class="group flex flex-col overflow-hidden rounded-2xl border bg-[var(--bbp-bg)] shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--bbp-blue)] hover:shadow-md {pkg.featured
        ? 'border-[var(--bbp-blue)] ring-1 ring-[var(--bbp-blue)]/20'
        : 'border-[var(--bbp-border)]'}"
>
    <Link
        href={`/kelas/${pkg.id}`}
        class="relative block aspect-[1055/1491] w-full overflow-hidden bg-[#072963]"
        aria-label={`Lihat detail ${pkg.name}`}
    >
        {#if pkg.coverUrl}
            <img
                src={pkg.coverUrl}
                alt={`Cover ${pkg.name}`}
                class="h-full w-full object-contain object-center transition-transform duration-300 group-hover:scale-[1.02]"
                loading="lazy"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-slate-950/20"
            ></div>
        {:else}
            <div
                class="flex h-full w-full flex-col items-center justify-center bg-[#0B3D91] px-6 text-center text-white"
            >
                <BookOpen class="size-9 text-amber-300" aria-hidden="true" />
                <p class="mt-2.5 text-lg font-bold tracking-tight">
                    {pkg.name}
                </p>
                <p class="mt-0.5 text-xs text-slate-200">
                    {pkg.category}
                </p>
            </div>
        {/if}

        <div class="absolute top-3 right-3 left-3 flex flex-wrap items-start justify-between gap-2">
            <span
                class="rounded-md bg-slate-950/75 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur-xs"
            >
                {pkg.category}
            </span>

            {#if pkg.featured}
                <span
                    class="inline-flex items-center gap-1 rounded-md bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-slate-950 shadow-xs"
                >
                    <Award class="size-3.5" aria-hidden="true" />
                    Pilihan Favorit
                </span>
            {/if}
        </div>

        <div class="absolute right-3 bottom-3 left-3 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-white">
            <span class="inline-flex items-center gap-1 rounded-md bg-[#0B3D91]/90 px-2.5 py-1">
                <BookOpen class="size-3.5" aria-hidden="true" />
                {pkg.sessions} Pertemuan
            </span>
            {#if pkg.quota}
                <span class="inline-flex items-center gap-1 rounded-md bg-slate-950/75 px-2.5 py-1">
                    <Users class="size-3.5 text-amber-300" aria-hidden="true" />
                    Kuota {pkg.quota}
                </span>
            {/if}
        </div>
    </Link>

    <div class="flex flex-1 flex-col justify-between p-5">
        <div>
            <h3 class="text-xl font-bold tracking-tight text-[var(--bbp-text)]">
                <Link
                    href={`/kelas/${pkg.id}`}
                    class="hover:text-[var(--bbp-navy)] hover:underline"
                >
                    {pkg.name}
                </Link>
            </h3>
            <p class="mt-1.5 text-sm leading-relaxed text-[var(--bbp-muted)]">
                {pkg.summary}
            </p>

            <div
                class="mt-4 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-3.5"
            >
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-xs font-medium text-[var(--bbp-muted)]">
                        Total Paket
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight text-[var(--bbp-navy)] tabular-nums">
                        {pkg.totalFee}
                    </span>
                </div>
                <dl class="mt-2.5 space-y-1 border-t border-[var(--bbp-border)] pt-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-[var(--bbp-muted)]">
                            {pkg.sessions}x @ {pkg.perSessionFee}
                        </dt>
                        <dd class="font-semibold text-[var(--bbp-text)] tabular-nums">
                            {pkg.tuitionTotal}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[var(--bbp-muted)]">
                            Biaya Pendaftaran
                        </dt>
                        <dd class="font-semibold text-[var(--bbp-text)] tabular-nums">
                            {pkg.registrationFee}
                        </dd>
                    </div>
                </dl>
            </div>

            <ul class="mt-4 space-y-2 text-sm text-[var(--bbp-text)]">
                {#each pkg.outputs as output (output)}
                    <li class="flex items-start gap-2">
                        <span
                            class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-[var(--bbp-surface)] text-[var(--bbp-navy)]"
                            aria-hidden="true"
                        >
                            <Check class="size-3" />
                        </span>
                        <span class="leading-snug">{output}</span>
                    </li>
                {/each}
            </ul>
        </div>

        <div class="mt-5 flex flex-col gap-2">
            <Link
                href={toUrl(login())}
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#0B3D91] px-4 text-sm font-bold text-white transition-colors hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
            >
                Daftar {pkg.name}
            </Link>
            <Link
                href={`/kelas/${pkg.id}`}
                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-4 text-sm font-semibold text-[var(--bbp-text)] transition-colors hover:border-[var(--bbp-blue)] hover:text-[var(--bbp-navy)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
            >
                <span>Lihat Detail &amp; Materi</span>
                <ArrowRight class="size-4" aria-hidden="true" />
            </Link>
        </div>
    </div>
</article>
