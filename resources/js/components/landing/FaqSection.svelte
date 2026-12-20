<script lang="ts">
    import { untrack } from 'svelte';
    import { cubicOut } from 'svelte/easing';
    import { slide } from 'svelte/transition';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import { faqs as defaultFaqs, type FaqItem } from '@/data/landing';

    let {
        items = defaultFaqs,
    }: {
        items?: FaqItem[];
    } = $props();

    let openIds = $state<Record<string, boolean>>({
        [untrack(() => items[0]?.id ?? 'faq-1')]: true,
    });

    function toggleFaq(id: string): void {
        openIds = {
            ...openIds,
            [id]: !openIds[id],
        };
    }
</script>

<section
    id="faq"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div>
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Pertanyaan yang Sering Diajukan (FAQ)
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                Jawaban atas pertanyaan umum calon peserta dan orang tua
                seputar pendaftaran, biaya, dan pelaksanaan kelas.
            </p>
        </div>

        <div class="mt-8 space-y-3">
            {#each items as item (item.id)}
                {@const isOpen = Boolean(openIds[item.id])}
                <div
                    class="rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)]"
                >
                    <h3>
                        <button
                            type="button"
                            aria-expanded={isOpen}
                            aria-controls={`panel-${item.id}`}
                            onclick={() => toggleFaq(item.id)}
                            class="flex min-h-11 w-full cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left text-sm font-bold text-[var(--bbp-text)] transition-colors hover:text-[var(--bbp-navy)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)] sm:text-base"
                        >
                            <span>{item.question}</span>
                            <ChevronDown
                                class="size-4 shrink-0 text-[var(--bbp-muted)] transition-transform duration-200 {isOpen
                                    ? 'rotate-180'
                                    : ''}"
                                aria-hidden="true"
                            />
                        </button>
                    </h3>
                    {#if isOpen}
                        <div
                            id={`panel-${item.id}`}
                            transition:slide={{ duration: 220, easing: cubicOut }}
                            class="border-t border-[var(--bbp-border)] px-5 py-4 text-sm leading-relaxed text-[var(--bbp-muted)]"
                        >
                            {item.answer}
                        </div>
                    {/if}
                </div>
            {/each}
        </div>
    </div>
</section>
