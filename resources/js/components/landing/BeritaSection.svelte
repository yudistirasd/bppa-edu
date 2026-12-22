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
    class="border-b border-(--bbp-border) bg-(--bbp-bg) py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div class="max-w-2xl">
                <h2
                    class="text-2xl font-bold tracking-tight text-(--bbp-text) sm:text-3xl"
                >
                    Berita Kursus &amp; Pengumuman
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-(--bbp-muted) sm:text-base">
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
                        class="inline-flex min-h-11 items-center rounded-md border px-3.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : 'border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) hover:border-(--bbp-blue)'}"
                    >
                        {cat}
                    </button>
                {/each}
            </div>
        </div>

        {#if filteredPosts.length === 0}
            <div
                class="mt-8 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-6 text-center text-sm text-(--bbp-muted)"
            >
                Belum ada artikel pada kategori {selectedCategory}.
            </div>
        {:else}
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                {#each filteredPosts as post (post.id)}
                    <article
                        class="group flex flex-col overflow-hidden rounded-2xl border border-(--bbp-border) bg-(--bbp-surface) shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-(--bbp-blue) hover:shadow-md"
                    >
                        <Link
                            href={`/berita/${post.slug ?? post.id}`}
                            class="relative block aspect-video w-full overflow-hidden bg-(--bbp-surface)"
                            tabindex={-1}
                            aria-hidden="true"
                        >
                            {#if post.coverUrl}
                                <img
                                    src={post.coverUrl}
                                    alt={`Cover berita ${post.title}`}
                                    loading="lazy"
                                    class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.02]"
                                />
                            {:else}
                                <div
                                    class="flex h-full w-full items-center justify-center bg-(--bbp-surface) p-6"
                                >
                                    <img
                                        src="/logo-transparan.webp"
                                        alt=""
                                        loading="lazy"
                                        class="h-auto w-1/2 max-w-36 object-contain opacity-90 transition-transform duration-300 group-hover:scale-[1.02]"
                                    />
                                </div>
                            {/if}
                        </Link>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded bg-(--bbp-bg) px-2.5 py-1 font-semibold text-(--bbp-navy)"
                                    >
                                        <Newspaper
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {post.category}
                                    </span>
                                    <span class="text-(--bbp-muted)">
                                        {post.date}
                                    </span>
                                </div>

                                <h3 class="mt-3 text-lg font-bold text-(--bbp-text)">
                                    <Link
                                        href={`/berita/${post.slug ?? post.id}`}
                                        class="hover:text-(--bbp-navy) hover:underline"
                                    >
                                        {post.title}
                                    </Link>
                                </h3>
                                <p class="mt-2 text-sm leading-relaxed text-(--bbp-muted)">
                                    {post.summary}
                                </p>
                            </div>

                            <Link
                                href={`/berita/${post.slug ?? post.id}`}
                                class="mt-5 inline-flex min-h-11 w-fit items-center gap-1.5 rounded-md border border-(--bbp-navy) px-4 text-sm font-semibold text-(--bbp-navy) transition-colors hover:bg-[#0B3D91] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
                            >
                                Baca Selengkapnya
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </article>
                {/each}
            </div>
        {/if}
    </div>
</section>
