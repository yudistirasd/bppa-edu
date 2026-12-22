<script lang="ts">
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ClipboardList from '@lucide/svelte/icons/clipboard-list';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import X from '@lucide/svelte/icons/x';
    import ZoomIn from '@lucide/svelte/icons/zoom-in';
    import {
        academyBrand as defaultBrand,
        facilities as defaultFacilities,
        requirements as defaultRequirements,
        type AcademyBrand,
        type FacilityItem,
    } from '@/data/landing';

    let {
        brand = defaultBrand,
        facilitiesList = defaultFacilities,
        requirementsList = defaultRequirements,
    }: {
        brand?: AcademyBrand;
        facilitiesList?: Array<string | FacilityItem>;
        requirementsList?: string[];
    } = $props();

    const normalizedFacilities = $derived(
        facilitiesList
            .map((item) =>
                typeof item === 'string'
                    ? { label: item, image: null }
                    : { label: item.label, image: item.image ?? null },
            )
            .filter((item) => item.label.trim() !== ''),
    );

    const visualFacilities = $derived(
        normalizedFacilities.filter((item) => Boolean(item.image)),
    );
    const textFacilities = $derived(
        normalizedFacilities.filter((item) => !item.image),
    );

    let lightbox = $state<{ open: boolean; url: string; label: string }>({
        open: false,
        url: '',
        label: '',
    });

    function openLightbox(url: string, label: string): void {
        lightbox = { open: true, url, label };
    }

    function closeLightbox(): void {
        lightbox = { ...lightbox, open: false };
    }
</script>

<svelte:window
    onkeydown={(e) => {
        if (lightbox.open && e.key === 'Escape') closeLightbox();
    }}
/>

<section
    id="fasilitas-persyaratan"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Fasilitas &amp; Persyaratan
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                Perlengkapan dan dukungan belajar tatap muka yang aman dengan
                laporan rutin ke orang tua.
            </p>
        </div>

        {#if visualFacilities.length > 0}
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                {#each visualFacilities as item, idx (`visual-${item.label}-${idx}`)}
                    <article
                        class="group flex flex-col overflow-hidden rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--bbp-blue)] hover:shadow-md"
                    >
                        <button
                            type="button"
                            onclick={() => openLightbox(item.image!, item.label)}
                            aria-label={`Perbesar foto ${item.label}`}
                            class="relative aspect-[4/3] w-full cursor-zoom-in overflow-hidden border-b border-[var(--bbp-border)] bg-white p-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"
                        >
                            <img
                                src={item.image!}
                                alt={item.label}
                                loading="lazy"
                                class="h-full w-full object-contain object-center transition-transform duration-300 group-hover:scale-105"
                            />
                            <span
                                aria-hidden="true"
                                class="absolute inset-0 flex items-center justify-center bg-slate-950/0 text-white opacity-0 transition-all group-hover:bg-slate-950/30 group-hover:opacity-100"
                            >
                                <ZoomIn class="size-5" />
                            </span>
                        </button>
                        <div class="flex flex-1 items-start gap-2.5 p-5">
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-[var(--bbp-blue)]"
                                aria-hidden="true"
                            />
                            <h3 class="text-base font-bold leading-snug text-[var(--bbp-navy)]">
                                {item.label}
                            </h3>
                        </div>
                    </article>
                {/each}
            </div>
        {/if}

        {#if textFacilities.length > 0}
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {#each textFacilities as item, idx (`text-${item.label}-${idx}`)}
                    <div
                        class="flex items-start gap-2.5 rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-4 py-3.5 text-sm font-medium text-[var(--bbp-text)] shadow-xs"
                    >
                        <CheckCircle2
                            class="mt-0.5 size-4 shrink-0 text-[var(--bbp-blue)]"
                            aria-hidden="true"
                        />
                        <span class="leading-snug">{item.label}</span>
                    </div>
                {/each}
            </div>
        {/if}

        {#if requirementsList.length > 0}
            <div
                class="mt-8 rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-6 shadow-xs"
            >
                <div class="grid gap-6 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-8">
                        <h3
                            class="flex items-center gap-2 text-lg font-bold text-[var(--bbp-navy)]"
                        >
                            <ClipboardList class="size-5" aria-hidden="true" />
                            Persyaratan Pendaftaran
                        </h3>
                        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                            {#each requirementsList as req, idx (`${req}-${idx}`)}
                                <li
                                    class="flex items-start gap-3 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] px-4 py-3 text-sm text-[var(--bbp-text)]"
                                >
                                    <span
                                        class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-[var(--bbp-gold)]/20 text-xs font-bold text-[var(--bbp-navy)]"
                                        aria-hidden="true"
                                    >
                                        {idx + 1}
                                    </span>
                                    <span class="leading-snug">{req}</span>
                                </li>
                            {/each}
                        </ul>
                    </div>

                    <div class="lg:col-span-4">
                        <div
                            class="flex h-full items-start gap-3 rounded-xl border border-[var(--bbp-blue)]/20 bg-[var(--bbp-blue)]/5 p-5"
                        >
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[var(--bbp-navy)] text-white"
                                aria-hidden="true"
                            >
                                <ShieldCheck class="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-bold text-[var(--bbp-navy)]">
                                    {brand.guarantee}
                                </p>
                                <p class="mt-1 text-xs leading-relaxed text-[var(--bbp-muted)]">
                                    Pendampingan bertahap hingga proyek selesai
                                    secara mandiri.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        {/if}
    </div>

    {#if lightbox.open && lightbox.url}
        <div
            role="dialog"
            aria-modal="true"
            aria-label={lightbox.label}
            tabindex="-1"
            onclick={(e) => {
                if (e.target === e.currentTarget) closeLightbox();
            }}
            onkeydown={(e) => {
                if (e.key === 'Escape') closeLightbox();
            }}
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-xs"
        >
            <button
                type="button"
                onclick={closeLightbox}
                aria-label="Tutup preview"
                class="fixed top-4 right-4 z-10 inline-flex size-9 items-center justify-center rounded-full bg-black/60 text-white transition-colors hover:bg-white/15"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
            <img
                src={lightbox.url}
                alt={lightbox.label}
                class="max-h-[88vh] max-w-[92vw] rounded object-contain"
            />
            <p
                class="pointer-events-none fixed bottom-4 left-1/2 max-w-[90vw] -translate-x-1/2 truncate rounded-full bg-black/50 px-3 py-1 text-xs text-white/85 backdrop-blur-sm"
            >
                {lightbox.label}
            </p>
        </div>
    {/if}
</section>
