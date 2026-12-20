<script lang="ts">
    import { onMount } from 'svelte';
    import { cubicOut } from 'svelte/easing';
    import { fly } from 'svelte/transition';
    import { Link } from '@inertiajs/svelte';
    import CalendarCheck from '@lucide/svelte/icons/calendar-check';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import {
        academyBrand as defaultBrand,
        heroSlides as defaultSlides,
        type AcademyBrand,
        type HeroSlide,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    let {
        isAuthenticated = false,
        brand = defaultBrand,
        slides = defaultSlides,
    }: {
        isAuthenticated?: boolean;
        brand?: AcademyBrand;
        slides?: HeroSlide[];
    } = $props();

    let currentSlideIndex = $state(0);
    let isPaused = $state(false);

    const activeSlide = $derived(slides[currentSlideIndex] ?? slides[0]);

    function nextSlide(): void {
        if (!slides.length) return;
        currentSlideIndex = (currentSlideIndex + 1) % slides.length;
    }

    function prevSlide(): void {
        if (!slides.length) return;
        currentSlideIndex =
            (currentSlideIndex - 1 + slides.length) % slides.length;
    }

    onMount(() => {
        const timer = window.setInterval(() => {
            if (!isPaused) {
                nextSlide();
            }
        }, 5000);

        return () => window.clearInterval(timer);
    });
</script>

<section
    class="relative overflow-hidden border-b border-(--bbp-border) bg-[#071D49] py-12 text-white sm:py-16"
>
    <img
        src="/images/hero-academy.jpg"
        alt=""
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-30"
    />
    <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 bg-[#071D49]/75"
    ></div>

    <div
        class="relative z-10 mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-10 lg:px-8"
    >
        <div class="lg:col-span-7">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                {brand.guarantee} | {brand.minAge}
            </p>

            <h1
                class="mt-2 text-3xl font-bold tracking-tight text-white sm:text-4xl lg:leading-[1.15]"
            >
                {brand.shortName} - {brand.name}
            </h1>
            <p class="mt-2 text-base font-medium text-sky-200 sm:text-lg">
                {brand.tagline}
            </p>

            <div
                role="region"
                aria-label="Sorotan program kursus"
                aria-live="polite"
                onmouseenter={() => (isPaused = true)}
                onmouseleave={() => (isPaused = false)}
                onfocusin={() => (isPaused = true)}
                onfocusout={() => (isPaused = false)}
                class="mt-5 rounded-xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="rounded bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-slate-950"
                    >
                        {activeSlide.tag}
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            onclick={prevSlide}
                            aria-label="Slide sebelumnya"
                            class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-md border border-white/25 bg-white/10 text-white transition-all duration-200 hover:bg-white/20 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <ChevronLeft class="size-4" aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            onclick={nextSlide}
                            aria-label="Slide berikutnya"
                            class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-md border border-white/25 bg-white/10 text-white transition-all duration-200 hover:bg-white/20 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <ChevronRight class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>

                {#key activeSlide.id}
                    <div
                        in:fly={{ y: 5, duration: 260, easing: cubicOut }}
                        class="mt-3"
                    >
                        <p class="text-lg font-bold text-white sm:text-xl">
                            {activeSlide.headline}
                        </p>
                        <p class="mt-1.5 text-sm text-slate-200">
                            {activeSlide.subtext}
                        </p>
                    </div>
                {/key}

                <div
                    class="mt-4 flex items-center gap-2"
                    role="tablist"
                    aria-label="Pilih sorotan program"
                >
                    {#each slides as slide, idx (slide.id)}
                        <button
                            type="button"
                            role="tab"
                            aria-selected={idx === currentSlideIndex}
                            aria-label={`Slide ${idx + 1}: ${slide.tag}`}
                            onclick={() => (currentSlideIndex = idx)}
                            class="h-2 cursor-pointer rounded-full transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white {idx ===
                            currentSlideIndex
                                ? 'w-7 bg-amber-400'
                                : 'w-2 bg-white/40 hover:bg-white/70'}"
                        ></button>
                    {/each}
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <Link
                    href={toUrl(isAuthenticated ? dashboard() : login())}
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-white px-6 text-sm font-bold text-[#0B3D91] transition-all duration-200 hover:bg-slate-100 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#071D49]"
                >
                    {isAuthenticated
                        ? 'Buka Portal Peserta'
                        : 'Daftar Sekarang'}
                </Link>
                <Link
                    href="/kelas"
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/35 bg-white/10 px-6 text-sm font-semibold text-white transition-all duration-200 hover:bg-white/20 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                >
                    Lihat Paket &amp; Biaya
                </Link>
            </div>

            <div
                class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-slate-200 sm:text-sm"
            >
                <span class="inline-flex items-center gap-1.5">
                    <ShieldCheck
                        class="size-4 text-amber-300"
                        aria-hidden="true"
                    />
                    Sertifikat, Transkrip &amp; Portofolio
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <CalendarCheck
                        class="size-4 text-amber-300"
                        aria-hidden="true"
                    />
                    Kelas Offline Senin - Sabtu
                </span>
            </div>
        </div>

        <aside
            aria-label="Promosi program dan gelombang pendaftaran"
            aria-live="polite"
            onmouseenter={() => (isPaused = true)}
            onmouseleave={() => (isPaused = false)}
            onfocusin={() => (isPaused = true)}
            onfocusout={() => (isPaused = false)}
            class="flex min-h-92.5 flex-col rounded-xl border border-(--bbp-border) bg-(--bbp-bg) p-5 text-(--bbp-text) shadow-lg sm:min-h-97.5 sm:p-6 lg:col-span-5"
        >
            {#key activeSlide.id}
                <div
                    in:fly={{ y: 5, duration: 260, easing: cubicOut }}
                    class="flex flex-1 flex-col justify-between"
                >
                    <div>
                        <div
                            class="flex items-center justify-between gap-3 border-b border-(--bbp-border) pb-3.5"
                        >
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wide text-(--bbp-muted)"
                                >
                                    {activeSlide.promo.eyebrow}
                                </p>
                                <h2
                                    class="mt-0.5 text-lg font-bold text-(--bbp-navy)"
                                >
                                    {activeSlide.promo.title}
                                </h2>
                            </div>
                            {#if activeSlide.promo.badge}
                                <span
                                    class="shrink-0 rounded bg-(--bbp-gold-soft) px-2.5 py-1 text-xs font-semibold text-(--bbp-gold)"
                                >
                                    {activeSlide.promo.badge}
                                </span>
                            {/if}
                        </div>

                        {#if activeSlide.promo.image}
                            <div
                                class="mt-4 overflow-hidden rounded-lg border border-(--bbp-border) bg-slate-100"
                            >
                                <img
                                    src={activeSlide.promo.image}
                                    alt={activeSlide.promo.imageAlt ??
                                        activeSlide.promo.title}
                                    class="h-40 w-full object-cover object-center sm:h-44"
                                />
                            </div>
                        {/if}

                        {#if activeSlide.promo.description}
                            <p
                                class="mt-4 text-sm leading-relaxed text-(--bbp-muted)"
                            >
                                {activeSlide.promo.description}
                            </p>
                        {/if}

                        {#if activeSlide.promo.highlights?.length}
                            <dl class="mt-4 space-y-2.5 text-sm">
                                {#each activeSlide.promo.highlights as item (item.label)}
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-(--bbp-muted)">
                                            {item.label}
                                        </dt>
                                        <dd
                                            class="text-right font-semibold text-(--bbp-text)"
                                        >
                                            {item.value}
                                        </dd>
                                    </div>
                                {/each}
                            </dl>
                        {/if}
                    </div>

                    <Link
                        href={activeSlide.promo.ctaHref.startsWith('#paket')
                            ? '/kelas'
                            : activeSlide.promo.ctaHref.startsWith('#timeline')
                              ? '/jadwal'
                              : activeSlide.promo.ctaHref.startsWith('#kurikulum')
                                ? '/kelas'
                                : activeSlide.promo.ctaHref}
                        class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#082E70] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
                    >
                        {activeSlide.promo.ctaLabel}
                    </Link>
                </div>
            {/key}
        </aside>
    </div>
</section>
