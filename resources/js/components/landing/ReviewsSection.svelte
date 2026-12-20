<script lang="ts">
    import MessageSquareQuote from '@lucide/svelte/icons/message-square-quote';
    import type { ReviewsSectionData } from '@/data/landing';

    const defaultReviews: ReviewsSectionData = {
        mode: 'placeholder',
        badge: 'Review Peserta & Orang Tua',
        headline: 'Ulasan Terverifikasi Akan Ditampilkan Setelah Gelombang 1 Berjalan',
        description:
            'Untuk menjaga keaslian informasi, BBP Academy hanya menampilkan ulasan nyata dari peserta dan wali murid yang telah mengikuti kelas. Data review akan diperbarui otomatis setelah evaluasi gelombang pertama selesai.',
        statusTitle: 'Status: Menunggu Data Asli',
        statusSubtitle: 'Slot siap diisi testimoni resmi peserta & wali murid.',
        items: [],
    };

    let {
        reviewsData = defaultReviews,
    }: {
        reviewsData?: ReviewsSectionData;
    } = $props();
</script>

<section
    id="review-peserta"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {#if reviewsData.mode === 'published' && reviewsData.items.length > 0}
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--bbp-navy)]">
                    <MessageSquareQuote class="size-4" aria-hidden="true" />
                    <span>{reviewsData.badge}</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl">
                    {reviewsData.headline}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                    {reviewsData.description}
                </p>
            </div>

            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                {#each reviewsData.items as item (item.id)}
                    <article
                        class="flex flex-col justify-between rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-5"
                    >
                        <p class="text-sm leading-relaxed text-[var(--bbp-text)]">
                            &ldquo;{item.quote}&rdquo;
                        </p>
                        <div class="mt-4 border-t border-[var(--bbp-border)] pt-3">
                            <p class="text-sm font-bold text-[var(--bbp-navy)]">
                                {item.author}
                            </p>
                            <p class="text-xs text-[var(--bbp-muted)]">
                                {item.role}
                            </p>
                        </div>
                    </article>
                {/each}
            </div>
        {:else}
            <div
                class="flex flex-col gap-6 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--bbp-navy)]">
                        <MessageSquareQuote class="size-4" aria-hidden="true" />
                        <span>{reviewsData.badge}</span>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-[var(--bbp-text)]">
                        {reviewsData.headline}
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                        {reviewsData.description}
                    </p>
                </div>

                <div
                    class="shrink-0 rounded-lg border border-dashed border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-5 py-4 text-sm text-[var(--bbp-muted)]"
                >
                    <p class="font-semibold text-[var(--bbp-text)]">
                        {reviewsData.statusTitle}
                    </p>
                    <p class="mt-1 text-xs">
                        {reviewsData.statusSubtitle}
                    </p>
                </div>
            </div>
        {/if}
    </div>
</section>
