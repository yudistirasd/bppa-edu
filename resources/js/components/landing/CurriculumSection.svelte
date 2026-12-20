<script lang="ts">
    import { cubicOut } from 'svelte/easing';
    import { fly } from 'svelte/transition';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import {
        curricula as defaultCurricula,
        type CurriculumTrack,
    } from '@/data/landing';

    let {
        tracks = defaultCurricula,
    }: {
        tracks?: CurriculumTrack[];
    } = $props();

    let selectedTrackId = $state<string | null>(null);

    const activeTrack = $derived(
        tracks.find((c) => c.id === selectedTrackId) ?? tracks[0],
    );
</script>

<section
    id="kurikulum-materi"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Kurikulum &amp; Materi yang Dipelajari
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                Pilih kelas untuk melihat rincian materi per pertemuan, target
                pencapaian, hasil karya akhir, serta standar kelulusan.
            </p>
        </div>

        <div
            role="tablist"
            aria-label="Pilih kurikulum kelas"
            class="mt-6 flex flex-wrap gap-2"
        >
            {#each tracks as track (track.id)}
                {@const isActive = track.id === activeTrack?.id}
                <button
                    type="button"
                    role="tab"
                    aria-selected={isActive}
                    onclick={() => (selectedTrackId = track.id)}
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-md border px-4 text-sm font-semibold transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)] {isActive
                        ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                        : 'border-[var(--bbp-border)] bg-[var(--bbp-surface)] text-[var(--bbp-text)] hover:border-[var(--bbp-blue)]'}"
                >
                    {track.label}
                </button>
            {/each}
        </div>

        <div
            class="mt-6 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-5 sm:p-6"
        >
            {#key activeTrack.id}
                <div in:fly={{ y: 6, duration: 220, easing: cubicOut }}>
                    <div
                        class="flex flex-col gap-3 border-b border-[var(--bbp-border)] pb-4 lg:flex-row lg:items-center lg:justify-between"
                    >
                <div>
                    <h3 class="text-xl font-bold text-[var(--bbp-navy)]">
                        {activeTrack.label}
                    </h3>
                    <p class="mt-0.5 text-sm text-[var(--bbp-muted)]">
                        {activeTrack.subtitle}
                    </p>
                </div>
                <div
                    class="inline-flex items-center gap-2 rounded-md border border-[var(--bbp-border)] bg-[var(--bbp-bg)] px-3 py-2 text-xs font-semibold text-[var(--bbp-text)]"
                >
                    <Award
                        class="size-4 text-[var(--bbp-gold)]"
                        aria-hidden="true"
                    />
                    <span>Standar Lulus: {activeTrack.passingScore}</span>
                </div>
            </div>

            <div class="mt-6 grid gap-4 md:grid-cols-2">
                {#each activeTrack.topics as topic (topic.title)}
                    <article
                        class="flex flex-col justify-between rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-5"
                    >
                        <div>
                            <span
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--bbp-navy)]"
                            >
                                <BookOpen class="size-3.5" aria-hidden="true" />
                                {topic.meeting}
                            </span>
                            <h4 class="mt-1.5 text-base font-bold text-[var(--bbp-text)]">
                                {topic.title}
                            </h4>
                            <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--bbp-muted)]">
                                {#each topic.targets as target (target)}
                                    <li>{target}</li>
                                {/each}
                            </ul>
                        </div>

                        <div
                            class="mt-4 rounded-md border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-3.5 py-2.5 text-xs"
                        >
                            <span class="font-semibold text-[var(--bbp-text)]">
                                Hasil Karya:
                            </span>
                            <span class="text-[var(--bbp-muted)]">
                                {topic.deliverable}
                            </span>
                        </div>
                    </article>
                {/each}
            </div>

            <div
                class="mt-6 flex flex-col gap-3 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-[var(--bbp-muted)]">
                    <strong class="text-[var(--bbp-text)]">Dokumen Kelulusan:</strong>
                    Diberikan bagi peserta yang memenuhi standar {activeTrack.passingScore}.
                </p>
                <div class="flex flex-wrap gap-2">
                    {#each activeTrack.documents as doc (doc)}
                        <span
                            class="rounded bg-[var(--bbp-surface)] px-2.5 py-1 text-xs font-medium text-[var(--bbp-navy)]"
                        >
                            {doc}
                        </span>
                    {/each}
                </div>
            </div>
                </div>
            {/key}
        </div>
    </div>
</section>
