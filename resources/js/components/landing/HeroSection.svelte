<script lang="ts">
    import { onMount } from 'svelte';
    import { Link } from '@inertiajs/svelte';
    import CalendarCheck from '@lucide/svelte/icons/calendar-check';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import type {
        AcademyBrand,
        HeroSlide,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    let {
        isAuthenticated = false,
        brand,
        slides = [],
    }: {
        isAuthenticated?: boolean;
        brand?: AcademyBrand;
        slides?: HeroSlide[];
    } = $props();

    let currentSlideIndex = $state(0);
    let isPaused = $state(false);

    function resolveHeroHref(href?: string | null): string {
        if (!href) return '';
        if (href.startsWith('#paket')) return '/kelas';
        if (href.startsWith('#timeline')) return '/jadwal';
        if (href.startsWith('#kurikulum')) return '/kelas';
        return href;
    }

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
            if (!isPaused && slides.length > 1) {
                nextSlide();
            }
        }, 5000);

        return () => window.clearInterval(timer);
    });
</script>

<section
    data-hero-section
    aria-label="Sorotan program kursus"
    onmouseenter={() => (isPaused = true)}
    onmouseleave={() => (isPaused = false)}
    onfocusin={() => (isPaused = true)}
    onfocusout={() => (isPaused = false)}
    class="relative min-h-[540px] overflow-hidden border-b border-(--bbp-border) bg-[#071D49] text-white sm:h-[520px] lg:h-[500px] xl:h-[540px]"
>
    {#each slides as slide, idx (slide.id)}
        {@const isActive = idx === currentSlideIndex}
        <div
            aria-hidden={!isActive}
            class="absolute inset-0 transition-opacity duration-700 ease-in-out {isActive
                ? 'z-10 opacity-100 pointer-events-auto'
                : 'z-0 opacity-0 pointer-events-none'}"
        >
            {#if slide.layout === 'image' && slide.image}
                {@const bannerHref = resolveHeroHref(slide.ctaHref)}
                <div class="relative h-full w-full overflow-hidden bg-[#071D49]">
                    <img
                        src={slide.image}
                        alt=""
                        aria-hidden="true"
                        fetchpriority={idx === 0 ? 'high' : 'auto'}
                        loading={idx === 0 ? 'eager' : 'lazy'}
                        class="pointer-events-none absolute inset-0 h-full w-full scale-110 object-cover object-center opacity-85 blur-2xl"
                    />
                    {#if bannerHref}
                        <Link
                            href={bannerHref}
                            tabindex={isActive ? 0 : -1}
                            aria-label={slide.imageAlt || slide.tag || 'Lihat promo'}
                            class="relative z-10 block h-full w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white"
                        >
                            <img
                                src={slide.image}
                                alt={slide.imageAlt || slide.tag || 'Banner promosi BBP Academy'}
                                fetchpriority={idx === 0 ? 'high' : 'auto'}
                                loading={idx === 0 ? 'eager' : 'lazy'}
                                class="h-full w-full object-contain object-center"
                            />
                        </Link>
                    {:else}
                        <img
                            src={slide.image}
                            alt={slide.imageAlt || slide.tag || 'Banner promosi BBP Academy'}
                            fetchpriority={idx === 0 ? 'high' : 'auto'}
                            loading={idx === 0 ? 'eager' : 'lazy'}
                            class="relative z-10 h-full w-full object-contain object-center"
                        />
                    {/if}
                </div>
            {:else}
                <div class="relative flex h-full w-full items-center py-10 pb-16 sm:py-12 sm:pb-16">
                    <img
                        src="/images/hero-academy.jpg"
                        alt=""
                        aria-hidden="true"
                        fetchpriority={idx === 0 ? 'high' : 'auto'}
                        loading={idx === 0 ? 'eager' : 'lazy'}
                        class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-30"
                    />
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 bg-[#071D49]/75"
                    ></div>

                    <div
                        class="relative z-10 mx-auto grid w-full max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-10 lg:px-14"
                    >
                        <div class="lg:col-span-7">
                            {#if brand?.permitNumber}
                                <div
                                    class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-amber-300/40 bg-amber-400/15 px-3 py-1 text-xs font-semibold text-amber-200"
                                >
                                    <ShieldCheck
                                        class="size-3.5 shrink-0 text-amber-300"
                                        aria-hidden="true"
                                    />
                                    <span>Lembaga Resmi &middot; {brand.permitNumber}</span>
                                </div>
                            {/if}

                            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                                {brand?.guarantee ?? ''} | {brand?.minAge ?? ''}
                            </p>

                            <h1
                                class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl lg:text-4xl lg:leading-[1.15]"
                            >
                                Berkah Bina Prestasi Academy
                            </h1>
                            <p class="mt-1.5 text-sm font-medium text-sky-200 sm:text-base lg:text-lg">
                                {brand?.tagline ?? ''}
                            </p>
                            <p class="mt-1 text-xs font-medium italic text-amber-200 sm:text-sm">
                                &ldquo;Keberhasilan dan Kepuasan Konsumen itu adalah Moto Kami&rdquo;
                            </p>

                            <div
                                role="region"
                                aria-label="Sorotan program kursus"
                                class="mt-4 rounded-xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm sm:p-5"
                            >
                                <span
                                    class="inline-block rounded bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-slate-950"
                                >
                                    {slide.tag}
                                </span>
                                <p class="mt-2.5 text-base font-bold text-white sm:text-lg lg:text-xl">
                                    {slide.headline}
                                </p>
                                <p class="mt-1 text-sm text-slate-200">
                                    {slide.subtext}
                                </p>
                            </div>

                            <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                <Link
                                    href={toUrl(isAuthenticated ? dashboard() : login())}
                                    tabindex={isActive ? 0 : -1}
                                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-white px-6 text-sm font-bold text-[#0B3D91] transition-all duration-200 hover:bg-slate-100 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#071D49]"
                                >
                                    {isAuthenticated
                                        ? 'Buka Portal Peserta'
                                        : 'Daftar Sekarang'}
                                </Link>
                                <Link
                                    href="/kelas"
                                    tabindex={isActive ? 0 : -1}
                                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/35 bg-white/10 px-6 text-sm font-semibold text-white transition-all duration-200 hover:bg-white/20 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                >
                                    Lihat Paket &amp; Investasi
                                </Link>
                            </div>

                            <p class="mt-2.5 text-xs font-medium text-sky-100 sm:text-sm">
                                Investasi mulai dari <span class="font-bold text-amber-300">Rp 50.000/pertemuan</span> (paket 8 pertemuan mulai <span class="font-bold text-amber-300">Rp 400.000</span>).
                            </p>

                            <div
                                class="mt-4 hidden flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-slate-200 sm:flex sm:text-sm"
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
                            class="hidden flex-col justify-between rounded-xl border border-(--bbp-border) bg-(--bbp-bg) p-5 text-(--bbp-text) shadow-lg lg:col-span-5 lg:flex lg:p-6"
                        >
                            <div>
                                <div
                                    class="flex items-center justify-between gap-3 border-b border-(--bbp-border) pb-3"
                                >
                                    <div>
                                        <p
                                            class="text-xs font-semibold uppercase tracking-wide text-(--bbp-muted)"
                                        >
                                            {slide.promo.eyebrow}
                                        </p>
                                        <h2
                                            class="mt-0.5 text-lg font-bold text-(--bbp-navy)"
                                        >
                                            {slide.promo.title}
                                        </h2>
                                    </div>
                                    {#if slide.promo.badge}
                                        <span
                                            class="shrink-0 rounded bg-(--bbp-gold-soft) px-2.5 py-1 text-xs font-semibold text-(--bbp-gold)"
                                        >
                                            {slide.promo.badge}
                                        </span>
                                    {/if}
                                </div>

                                {#if slide.promo.image}
                                    <div
                                        class="mt-3.5 overflow-hidden rounded-lg border border-(--bbp-border) bg-slate-100"
                                    >
                                        <img
                                            src={slide.promo.image}
                                            alt={slide.promo.imageAlt ??
                                                slide.promo.title}
                                            class="h-36 w-full object-cover object-center xl:h-44"
                                        />
                                    </div>
                                {/if}

                                {#if slide.promo.description}
                                    <p
                                        class="mt-3.5 line-clamp-3 text-sm leading-relaxed text-(--bbp-muted)"
                                    >
                                        {slide.promo.description}
                                    </p>
                                {/if}

                                {#if slide.promo.highlights?.length}
                                    <dl class="mt-3.5 space-y-2 text-sm">
                                        {#each slide.promo.highlights as item (item.label)}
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
                                href={resolveHeroHref(slide.promo.ctaHref)}
                                tabindex={isActive ? 0 : -1}
                                class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#082E70] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
                            >
                                {slide.promo.ctaLabel}
                            </Link>
                        </aside>
                    </div>
                </div>
            {/if}
        </div>
    {/each}

    {#if slides.length > 1}
        <button
            type="button"
            onclick={prevSlide}
            aria-label="Slide sebelumnya"
            class="absolute top-1/2 left-2.5 z-20 inline-flex size-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/35 text-white backdrop-blur-sm transition-all duration-200 hover:bg-black/60 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:left-4 sm:size-11"
        >
            <ChevronLeft class="size-5" aria-hidden="true" />
        </button>
        <button
            type="button"
            onclick={nextSlide}
            aria-label="Slide berikutnya"
            class="absolute top-1/2 right-2.5 z-20 inline-flex size-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/35 text-white backdrop-blur-sm transition-all duration-200 hover:bg-black/60 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:right-4 sm:size-11"
        >
            <ChevronRight class="size-5" aria-hidden="true" />
        </button>

        <div
            role="tablist"
            aria-label="Pilih sorotan program"
            class="absolute bottom-3 left-1/2 z-20 flex -translate-x-1/2 items-center gap-0.5 rounded-full bg-black/35 px-2 py-0.5 backdrop-blur-sm"
        >
            {#each slides as slide, idx (slide.id)}
                <button
                    type="button"
                    role="tab"
                    aria-selected={idx === currentSlideIndex}
                    aria-label={`Slide ${idx + 1}: ${slide.imageAlt || slide.tag || 'Banner'}`}
                    onclick={() => (currentSlideIndex = idx)}
                    class="inline-flex min-h-6 min-w-6 cursor-pointer items-center justify-center rounded-full px-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                >
                    <span
                        class="block h-2 rounded-full transition-all duration-300 {idx ===
                        currentSlideIndex
                            ? 'w-7 bg-amber-400'
                            : 'w-2 bg-white/50 hover:bg-white/80'}"
                    ></span>
                </button>
            {/each}
        </div>
    {/if}
</section>
