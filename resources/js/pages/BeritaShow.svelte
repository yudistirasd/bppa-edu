<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Newspaper from '@lucide/svelte/icons/newspaper';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type {
        AcademyBrand,
        AnnouncementData,
        BlogContentBlock,
        BlogPost,
        HelpdeskData,
        SectionWrapper,
    } from '@/data/landing';

    let {
        post,
        relatedPosts = [],
        brand,
        announcement,
        helpdesk,
    }: {
        post: BlogPost;
        relatedPosts?: BlogPost[];
        brand: AcademyBrand;
        announcement?: SectionWrapper<AnnouncementData>;
        helpdesk: HelpdeskData;
    } = $props();

    const firstImageUrl = $derived.by(() => {
        for (const block of post.content) {
            if (typeof block !== 'string') {
                if (block.type === 'image' && block.url) {
                    return block.url;
                }
                if (block.type === 'html' && block.html) {
                    const match = block.html.match(/<img[^>]+src=["']([^"']+)["']/i);
                    if (match?.[1]) return match[1];
                }
            }
        }
        return null;
    });

    function isStringBlock(block: BlogContentBlock): block is string {
        return typeof block === 'string';
    }
</script>

<svelte:head>
    <title>{post.title} - {brand.shortName}</title>
    <meta name="description" content={post.summary} />
    <meta property="og:type" content="article" />
    <meta property="og:title" content={post.title} />
    <meta property="og:description" content={post.summary} />
    {#if firstImageUrl}
        <meta property="og:image" content={firstImageUrl} />
    {/if}
</svelte:head>

<PublicLayout {brand} {announcement} {helpdesk}>
    <div class="py-10 sm:py-14">
        <article class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <Link
                href="/berita"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--bbp-navy)] hover:underline"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                Kembali ke Berita &amp; Pengumuman
            </Link>

            <header class="mt-6 border-b border-[var(--bbp-border)] pb-6">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span
                        class="inline-flex items-center gap-1.5 rounded bg-[var(--bbp-surface)] px-2.5 py-1 font-semibold text-[var(--bbp-navy)]"
                    >
                        <Newspaper class="size-3.5" aria-hidden="true" />
                        {post.category}
                    </span>
                    <span class="inline-flex items-center gap-1 text-[var(--bbp-muted)]">
                        <CalendarDays class="size-3.5" aria-hidden="true" />
                        {post.date}
                    </span>
                </div>

                <h1
                    class="mt-3 text-2xl font-extrabold tracking-tight text-[var(--bbp-text)] sm:text-4xl"
                >
                    {post.title}
                </h1>
                <p class="mt-3 text-base leading-relaxed text-[var(--bbp-muted)]">
                    {post.summary}
                </p>
            </header>

            <div class="blog-prose mt-8 space-y-5 text-base leading-relaxed text-[var(--bbp-text)]">
                {#each post.content as block, idx (idx)}
                    {#if isStringBlock(block)}
                        <p>{block}</p>
                    {:else if block.type === 'html'}
                        <div>{@html block.html}</div>
                    {:else if block.type === 'paragraph'}
                        <p>{block.text}</p>
                    {:else if block.type === 'heading'}
                        <h2
                            class="pt-3 text-xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-2xl"
                        >
                            {block.text}
                        </h2>
                    {:else if block.type === 'image'}
                        <figure class="my-6 overflow-hidden rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)]">
                            <img
                                src={block.url}
                                alt={block.caption || post.title}
                                class="max-h-[480px] w-full object-cover"
                            />
                            {#if block.caption}
                                <figcaption class="px-4 py-2.5 text-center text-xs text-[var(--bbp-muted)]">
                                    {block.caption}
                                </figcaption>
                            {/if}
                        </figure>
                    {:else if block.type === 'list'}
                        <ul class="list-disc space-y-1.5 pl-6 text-[var(--bbp-text)]">
                            {#each block.items as item, itemIdx (itemIdx)}
                                <li>{item}</li>
                            {/each}
                        </ul>
                    {/if}
                {/each}
            </div>
        </article>

        {#if relatedPosts.length > 0}
            <section
                class="mx-auto mt-14 max-w-5xl border-t border-[var(--bbp-border)] px-4 pt-10 sm:px-6 lg:px-8"
            >
                <h2 class="text-lg font-bold text-[var(--bbp-text)] sm:text-xl">
                    Artikel Lainnya
                </h2>
                <div class="mt-5 grid gap-4 md:grid-cols-3">
                    {#each relatedPosts as other (other.id)}
                        <Link
                            href={`/berita/${other.slug ?? other.id}`}
                            class="flex flex-col justify-between rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-4 transition-colors hover:border-[var(--bbp-navy)]"
                        >
                            <div>
                                <span class="text-xs font-semibold text-[var(--bbp-navy)]">
                                    {other.category}
                                </span>
                                <h3 class="mt-1.5 text-sm font-bold text-[var(--bbp-text)]">
                                    {other.title}
                                </h3>
                            </div>
                            <span class="mt-3 text-xs text-[var(--bbp-muted)]">
                                {other.date}
                            </span>
                        </Link>
                    {/each}
                </div>
            </section>
        {/if}
    </div>
</PublicLayout>

<style>
    :global(.blog-prose h2) {
        margin-top: 1.75rem;
        margin-bottom: 0.75rem;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.3;
    }

    :global(.blog-prose h3) {
        margin-top: 1.25rem;
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
        font-weight: 700;
    }

    :global(.blog-prose p) {
        margin-bottom: 1rem;
    }

    :global(.blog-prose ul) {
        margin-bottom: 1rem;
        list-style-type: disc;
        padding-left: 1.5rem;
    }

    :global(.blog-prose ol) {
        margin-bottom: 1rem;
        list-style-type: decimal;
        padding-left: 1.5rem;
    }

    :global(.blog-prose li) {
        margin-bottom: 0.35rem;
    }

    :global(.blog-prose blockquote) {
        margin: 1.25rem 0;
        border-left: 4px solid var(--bbp-navy);
        padding-left: 1rem;
        color: var(--bbp-muted);
        font-style: italic;
    }

    :global(.blog-prose img) {
        margin: 1.5rem auto;
        max-height: 480px;
        width: auto;
        border-radius: 0.75rem;
        border: 1px solid var(--bbp-border);
        object-fit: cover;
    }

    :global(.blog-prose a) {
        color: var(--bbp-navy);
        text-decoration: underline;
        text-underline-offset: 2px;
    }
</style>
