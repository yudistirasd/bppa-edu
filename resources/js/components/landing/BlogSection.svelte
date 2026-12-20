<script lang="ts">
    import Newspaper from '@lucide/svelte/icons/newspaper';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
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
    let activePost = $state<BlogPost | null>(null);
    let dialogOpen = $state(false);

    const filteredPosts = $derived(
        selectedCategory === 'Semua'
            ? posts
            : posts.filter((post) => post.category === selectedCategory),
    );

    function openPost(post: BlogPost): void {
        activePost = post;
        dialogOpen = true;
    }
</script>

<section
    id="blog-pengumuman"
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
                                {post.title}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                                {post.summary}
                            </p>
                        </div>

                        <button
                            type="button"
                            onclick={() => openPost(post)}
                            class="mt-5 inline-flex min-h-11 w-fit items-center rounded-md border border-[var(--bbp-navy)] px-4 text-sm font-semibold text-[var(--bbp-navy)] transition-colors hover:bg-[#0B3D91] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                        >
                            Baca Selengkapnya
                        </button>
                    </article>
                {/each}
            </div>
        {/if}
    </div>
</section>

<Dialog bind:open={dialogOpen}>
    <DialogContent
        class="max-w-xl border-[var(--bbp-border)] bg-[var(--bbp-bg)] text-[var(--bbp-text)]"
    >
        {#if activePost}
            <div class="space-y-1.5">
                <p class="text-xs font-semibold text-[var(--bbp-navy)]">
                    {activePost.category} | {activePost.date}
                </p>
                <DialogTitle class="text-xl font-bold text-[var(--bbp-text)]">
                    {activePost.title}
                </DialogTitle>
                <DialogDescription class="text-sm text-[var(--bbp-muted)]">
                    {activePost.summary}
                </DialogDescription>
            </div>
            <div class="mt-2 space-y-3 text-sm leading-relaxed text-[var(--bbp-text)]">
                {#each activePost.content as paragraph, idx (idx)}
                    <p>{paragraph}</p>
                {/each}
            </div>
            <DialogFooter class="mt-4">
                <button
                    type="button"
                    onclick={() => (dialogOpen = false)}
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                >
                    Tutup Artikel
                </button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>
