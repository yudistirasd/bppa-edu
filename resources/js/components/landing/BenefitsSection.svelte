<script lang="ts">
    import { benefits as defaultBenefits, type BenefitItem } from '@/data/landing';

    let {
        items = defaultBenefits,
        title = 'Benefit Resmi untuk Setiap Peserta',
        subtitle = 'Perlengkapan dan dokumen resmi yang diterima peserta selama dan setelah menyelesaikan program.',
    }: {
        items?: BenefitItem[];
        title?: string;
        subtitle?: string;
    } = $props();
</script>

<section class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h2 class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl">
                {title}
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                {subtitle}
            </p>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-3">
            {#each items as item (item.id)}
                <article
                    class="group flex flex-col overflow-hidden rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--bbp-blue)] hover:shadow-md"
                >
                    <div class="aspect-[4/3] w-full overflow-hidden bg-slate-200 dark:bg-slate-800">
                        <img
                            src={item.image}
                            alt={item.imageAlt}
                            class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-105"
                            loading="lazy"
                        />
                    </div>
                    <div class="p-5">
                        <h3 class="text-base font-bold text-[var(--bbp-navy)]">
                            {item.title}
                        </h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--bbp-muted)]">
                            {item.description}
                        </p>
                    </div>
                </article>
            {/each}
        </div>
    </div>
</section>
