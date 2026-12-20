<script lang="ts">
    import CourseCard from '@/components/landing/CourseCard.svelte';
    import {
        coursePackages as defaultPackages,
        paymentNotes as defaultPaymentNotes,
        type CoursePackage,
    } from '@/data/landing';

    type CategoryFilter = 'Semua' | CoursePackage['category'];

    let {
        packages = defaultPackages,
        notes = defaultPaymentNotes,
        showFilters = true,
    }: {
        packages?: CoursePackage[];
        notes?: string[];
        showFilters?: boolean;
    } = $props();

    const categories: CategoryFilter[] = [
        'Semua',
        'Produktivitas & Desain',
        'Hardware & Otomasi',
    ];

    let selectedCategory = $state<CategoryFilter>('Semua');

    const filteredPackages = $derived(
        selectedCategory === 'Semua'
            ? packages
            : packages.filter((p) => p.category === selectedCategory),
    );
</script>

<section
    id="paket-kursus"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div class="max-w-3xl">
                <h2
                    class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
                >
                    Paket Pembelajaran &amp; Rincian Biaya
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                    Transparansi biaya pertemuan dan pendaftaran sebelum memilih paket. Klik detail kelas untuk melihat cover dan rincian materi setiap pertemuan.
                </p>
            </div>

            {#if showFilters}
                <div
                    role="tablist"
                    aria-label="Filter kategori kelas"
                    class="flex flex-wrap gap-2"
                >
                    {#each categories as cat (cat)}
                        {@const isActive = cat === selectedCategory}
                        <button
                            type="button"
                            role="tab"
                            aria-selected={isActive}
                            onclick={() => (selectedCategory = cat)}
                            class="inline-flex min-h-11 cursor-pointer items-center rounded-md border px-3.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)] {isActive
                                ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                                : 'border-[var(--bbp-border)] bg-[var(--bbp-bg)] text-[var(--bbp-text)] hover:border-[var(--bbp-blue)]'}"
                        >
                            {cat}
                        </button>
                    {/each}
                </div>
            {/if}
        </div>

        {#if filteredPackages.length === 0}
            <div
                class="mt-8 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-8 text-center text-sm text-[var(--bbp-muted)]"
            >
                Belum ada kelas pada kategori {selectedCategory}.
            </div>
        {:else}
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                {#each filteredPackages as pkg (pkg.id)}
                    <CourseCard {pkg} />
                {/each}
            </div>
        {/if}

        <div
            class="mt-8 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-4 text-sm text-[var(--bbp-muted)]"
        >
            <p class="font-semibold text-[var(--bbp-text)]">
                Ketentuan Pembayaran &amp; Akses Modul:
            </p>
            <ul class="mt-1.5 list-disc space-y-1 pl-5">
                {#each notes as note (note)}
                    <li>{note}</li>
                {/each}
            </ul>
        </div>
    </div>
</section>
