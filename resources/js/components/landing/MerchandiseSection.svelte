<script lang="ts">
    import ShoppingBag from '@lucide/svelte/icons/shopping-bag';
    import { formatRupiah } from '@/lib/registration';
    import type { MerchandiseSectionData } from '@/data/landing';

    let {
        merchandiseData,
    }: {
        merchandiseData?: MerchandiseSectionData;
    } = $props();

    const items = $derived(
        Array.isArray(merchandiseData?.items)
            ? merchandiseData.items.filter((item) => String(item?.name ?? '').trim() !== '')
            : [],
    );
</script>

{#if merchandiseData && items.length > 0}
    <section
        id="merchandise-resmi"
        data-landing-section
        class="border-b border-(--bbp-border) bg-(--bbp-bg) py-12 sm:py-16"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 text-sm font-semibold text-(--bbp-navy)">
                    <ShoppingBag class="size-4" aria-hidden="true" />
                    <span>Merchandise Resmi</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-(--bbp-text) sm:text-3xl">
                    {merchandiseData.title || 'Merchandise Resmi'}
                </h2>
                {#if merchandiseData.subtitle}
                    <p class="mt-2 text-sm leading-relaxed text-(--bbp-muted)">
                        {merchandiseData.subtitle}
                    </p>
                {/if}
            </div>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                {#each items as item, idx (`${item.name}-${idx}`)}
                    <article
                        class="flex flex-col overflow-hidden rounded-xl border border-(--bbp-border) bg-(--bbp-surface)"
                    >
                        <div class="aspect-4/3 w-full overflow-hidden border-b border-(--bbp-border) bg-(--bbp-bg)">
                            {#if item.image}
                                <img
                                    src={item.image}
                                    alt={item.name}
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            {:else}
                                <div class="flex h-full w-full items-center justify-center text-(--bbp-muted)">
                                    <ShoppingBag class="size-10 opacity-40" aria-hidden="true" />
                                </div>
                            {/if}
                        </div>
                        <div class="flex flex-1 flex-col justify-between gap-2 p-4">
                            <h3 class="text-sm font-bold text-(--bbp-text) sm:text-base">
                                {item.name}
                            </h3>
                            <p class="text-sm font-extrabold text-(--bbp-navy) tabular-nums">
                                {formatRupiah(Number(item.price || 0))}
                            </p>
                        </div>
                    </article>
                {/each}
            </div>
        </div>
    </section>
{/if}
