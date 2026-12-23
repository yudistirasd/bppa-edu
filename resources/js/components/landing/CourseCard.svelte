<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Check from '@lucide/svelte/icons/check';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Users from '@lucide/svelte/icons/users';
    import type { CoursePackage } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { login } from '@/routes';

    let {
        pkg,
    }: {
        pkg: CoursePackage;
    } = $props();

    const slides = $derived(
        pkg.coverSlides && pkg.coverSlides.length > 0
            ? pkg.coverSlides
            : pkg.coverUrl
              ? [pkg.coverUrl]
              : [],
    );

    let slideIndex = $state(0);
    let paused = $state(false);

    $effect(() => {
        if (slides.length <= 1 || paused) {
            return;
        }
        const timer = setInterval(() => {
            slideIndex = (slideIndex + 1) % slides.length;
        }, 2000);
        return () => clearInterval(timer);
    });

    function prevSlide(e: MouseEvent) {
        e.preventDefault();
        e.stopPropagation();
        slideIndex = (slideIndex - 1 + slides.length) % slides.length;
    }

    function nextSlide(e: MouseEvent) {
        e.preventDefault();
        e.stopPropagation();
        slideIndex = (slideIndex + 1) % slides.length;
    }

    function goToSlide(e: MouseEvent, idx: number) {
        e.preventDefault();
        e.stopPropagation();
        slideIndex = idx;
    }
</script>

<article
    class="group flex flex-col overflow-hidden rounded-2xl border bg-(--bbp-bg) shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-(--bbp-blue) hover:shadow-md {pkg.featured
        ? 'border-(--bbp-blue) ring-1 ring-(--bbp-blue)/20'
        : 'border-(--bbp-border)'}"
>
    <div
        role="region"
        aria-label={`Cover ${pkg.name}`}
        onmouseenter={() => (paused = true)}
        onmouseleave={() => (paused = false)}
        class="relative aspect-1055/1491 w-full overflow-hidden bg-[#072963]"
    >
        <Link
            href={`/kelas/${pkg.id}`}
            class="absolute inset-0 block"
            aria-label={`Lihat detail ${pkg.name}`}
        >
            {#if slides.length > 0}
                {#each slides as slideUrl, idx (slideUrl)}
                    <img
                        src={slideUrl}
                        alt={`Cover ${pkg.name} ${idx + 1}`}
                        class="absolute inset-0 h-full w-full object-contain object-center transition-all duration-500 group-hover:scale-[1.02] {idx ===
                        slideIndex % slides.length
                            ? 'opacity-100'
                            : 'opacity-0'}"
                        loading={idx === 0 ? 'eager' : 'lazy'}
                    />
                {/each}
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 bg-linear-to-t from-slate-950/60 via-transparent to-slate-950/20"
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

            <div class="pointer-events-none absolute top-3 right-3 left-3 flex flex-wrap items-start justify-between gap-2">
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

            <div class="pointer-events-none absolute right-3 bottom-3 left-3 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-white">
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

        {#if slides.length > 1}
            <button
                type="button"
                aria-label="Slide sebelumnya"
                onclick={prevSlide}
                class="absolute top-1/2 left-2 z-20 inline-flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-slate-950/60 text-white backdrop-blur-xs transition-colors hover:bg-slate-950/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
            </button>
            <button
                type="button"
                aria-label="Slide berikutnya"
                onclick={nextSlide}
                class="absolute top-1/2 right-2 z-20 inline-flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-slate-950/60 text-white backdrop-blur-xs transition-colors hover:bg-slate-950/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
            >
                <ChevronRight class="size-4" aria-hidden="true" />
            </button>
            <div
                class="absolute right-3 bottom-12 left-3 z-20 flex items-center justify-center gap-1.5"
            >
                {#each slides as slideUrl, idx (slideUrl)}
                    <button
                        type="button"
                        aria-label={`Tampilkan cover ${idx + 1}`}
                        onclick={(e) => goToSlide(e, idx)}
                        class="h-2 cursor-pointer rounded-full transition-all duration-300 {idx ===
                        slideIndex % slides.length
                            ? 'w-5 bg-amber-400'
                            : 'w-2 bg-white/65 hover:bg-white'}"
                    ></button>
                {/each}
            </div>
        {/if}
    </div>

    <div class="flex flex-1 flex-col justify-between p-5">
        <div>
            <h3 class="text-xl font-bold tracking-tight text-(--bbp-text)">
                <Link
                    href={`/kelas/${pkg.id}`}
                    class="hover:text-(--bbp-navy) hover:underline"
                >
                    {pkg.name}
                </Link>
            </h3>
            <p class="mt-1.5 text-sm leading-relaxed text-(--bbp-muted)">
                {pkg.summary}
            </p>

            <div
                class="mt-4 rounded-xl border p-3.5 {pkg.discountPercent && pkg.discountPercent > 0
                    ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/25'
                    : 'border-(--bbp-border) bg-(--bbp-surface)'}"
            >
                {#if pkg.discountPercent && pkg.discountPercent > 0}
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-bold text-white">
                            HEMAT {pkg.discountPercent}%{pkg.discountAmount ? ` (${pkg.discountAmount})` : ''}
                        </span>
                        {#if pkg.grossTotal}
                            <span class="text-xs font-medium text-(--bbp-muted) line-through tabular-nums">
                                {pkg.grossTotal}
                            </span>
                        {/if}
                    </div>
                {/if}
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-xs font-semibold text-(--bbp-navy)">
                        {pkg.discountPercent && pkg.discountPercent > 0 ? 'Harga Paket' : 'Total Paket'}
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight text-[#0B3D91] tabular-nums dark:text-sky-300">
                        {pkg.totalFee}
                    </span>
                </div>
                {#if pkg.discountPercent && pkg.discountPercent > 0 && pkg.grossTotal}
                    <p class="mt-1 text-[11px] font-medium text-amber-800 dark:text-amber-300">
                        Bayar sekaligus satu paket, lebih hemat dari bayar satuan.
                    </p>
                {/if}
                <dl class="mt-2.5 space-y-1 border-t border-(--bbp-border) pt-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-(--bbp-muted)">
                            {pkg.sessions}x @ {pkg.perSessionFee}
                        </dt>
                        <dd class="font-semibold text-(--bbp-text) tabular-nums">
                            {pkg.tuitionTotal}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-(--bbp-muted)">
                            Biaya Pendaftaran
                        </dt>
                        <dd class="font-semibold text-(--bbp-text) tabular-nums">
                            {pkg.registrationFee}
                        </dd>
                    </div>
                    {#if pkg.examFee}
                        <div class="flex justify-between gap-2">
                            <dt class="text-(--bbp-muted)">Investasi Ujian</dt>
                            <dd class="font-semibold text-(--bbp-text) tabular-nums">
                                {pkg.examFee}
                            </dd>
                        </div>
                    {/if}
                    {#if pkg.grossTotal}
                        <div class="flex justify-between gap-2 border-t border-(--bbp-border)/70 pt-1">
                            <dt class="text-(--bbp-muted)">Total Normal</dt>
                            <dd class="font-semibold text-(--bbp-text) tabular-nums">
                                {pkg.grossTotal}
                            </dd>
                        </div>
                    {/if}
                    {#if pkg.discountPercent && pkg.discountPercent > 0}
                        <div class="flex justify-between gap-2">
                            <dt class="text-(--bbp-muted)">Diskon Paket ({pkg.discountPercent}%)</dt>
                            <dd class="font-semibold text-emerald-700 tabular-nums dark:text-emerald-400">
                                -{pkg.discountAmount ?? ''}
                            </dd>
                        </div>
                    {/if}
                    {#if pkg.totalAfterDiscount}
                        <div class="flex justify-between gap-2 border-t border-(--bbp-border)/70 pt-1">
                            <dt class="font-semibold text-(--bbp-navy)">Total setelah Diskon</dt>
                            <dd class="font-extrabold text-(--bbp-navy) tabular-nums">
                                {pkg.totalAfterDiscount}
                            </dd>
                        </div>
                    {/if}
                </dl>
            </div>

            <ul class="mt-4 space-y-2 text-sm text-(--bbp-text)">
                {#each pkg.outputs as output (output)}
                    <li class="flex items-start gap-2">
                        <span
                            class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-(--bbp-surface) text-(--bbp-navy)"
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
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#0B3D91] px-4 text-sm font-bold text-white transition-colors hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
            >
                Daftar {pkg.name}
            </Link>
            <Link
                href={`/kelas/${pkg.id}`}
                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-(--bbp-border) bg-(--bbp-surface) px-4 text-sm font-semibold text-(--bbp-text) transition-colors hover:border-(--bbp-blue) hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
            >
                <span>Lihat Detail &amp; Materi</span>
                <ArrowRight class="size-4" aria-hidden="true" />
            </Link>
        </div>
    </div>
</article>
