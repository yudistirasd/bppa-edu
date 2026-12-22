<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import Newspaper from '@lucide/svelte/icons/newspaper';
    import {
        blogPosts as defaultPosts,
        type BlogPost,
    } from '@/data/landing';

    type CategoryFilter = 'Semua' | BlogPost['category'];

    let {
        posts = defaultPosts,
    }: {
        posts?: BlogPost[];
    } = $props();

    const categories: CategoryFilter[] = [
        'Semua',
        'Pengumuman',
        'Panduan',
        'Kurikulum',
    ];

    let selectedCategory = $state<CategoryFilter>('Semua');

    const filteredPosts = $derived(
        selectedCategory === 'Semua'
            ? posts
            : posts.filter((post) => post.category === selectedCategory),
    );
</script>

<section
    id="berita-pengumuman"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div class="max-w-2xl">
                <h2
                    class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
                >
                    Berita Kursus &amp; Pengumuman
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                    Informasi pendaftaran, standar dokumen kelulusan, serta
                    panduan keamanan peserta.
                </p>
            </div>

            <div
                role="tablist"
                aria-label="Filter kategori berita"
                class="flex flex-wrap gap-2"
            >
                {#each categories as cat (cat)}
                    {@const isActive = cat === selectedCategory}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onclick={() => (selectedCategory = cat)}
                        class="inline-flex min-h-11 items-center rounded-md border px-3.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)] {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : 'border-[var(--bbp-border)] bg-[var(--bbp-surface)] text-[var(--bbp-text)] hover:border-[var(--bbp-blue)]'}"
                    >
                        {cat}
                    </button>
                {/each}
            </div>
        </div>

        {#if filteredPosts.length === 0}
            <div
                class="mt-8 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-6 text-center text-sm text-[var(--bbp-muted)]"
            >
                Belum ada artikel pada kategori {selectedCategory}.
            </div>
        {:else}
            <div class="mt-8 grid gap-5 md:grid-cols-3">
                {#each filteredPosts as post (post.id)}
                    <article
                        class="flex flex-col justify-between rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-5"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded bg-[var(--bbp-bg)] px-2.5 py-1 font-semibold text-[var(--bbp-navy)]"
                                >
                                    <Newspaper
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {post.category}
                                </span>
                                <span class="text-[var(--bbp-muted)]">
                                    {post.date}
                                </span>
                            </div>

                            <h3 class="mt-3 text-lg font-bold text-[var(--bbp-text)]">
                                <Link
                                    href={`/berita/${post.slug ?? post.id}`}
                                    class="hover:text-[var(--bbp-navy)] hover:underline"
                                >
                                    {post.title}
                                </Link>
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                                {post.summary}
                            </p>
                        </div>

                        <Link
                            href={`/berita/${post.slug ?? post.id}`}
                            class="mt-5 inline-flex min-h-11 w-fit items-center gap-1.5 rounded-md border border-[var(--bbp-navy)] px-4 text-sm font-semibold text-[var(--bbp-navy)] transition-colors hover:bg-[#0B3D91] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                        >
                            Baca Selengkapnya
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </article>
                {/each}
            </div>
        {/if}
    </div>
</section>
