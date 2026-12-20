<script lang="ts">
    import { cubicOut } from 'svelte/easing';
    import { fly } from 'svelte/transition';
    import Award from '@lucide/svelte/icons/award';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import FileUp from '@lucide/svelte/icons/file-up';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import IdCard from '@lucide/svelte/icons/id-card';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import PlayCircle from '@lucide/svelte/icons/play-circle';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import {
        waves as defaultWaves,
        type MilestoneIcon,
        type Wave,
    } from '@/data/landing';
    import { resolveMilestoneStatus } from '@/lib/date-range';

    let {
        wavesData = defaultWaves,
    }: {
        wavesData?: Wave[];
    } = $props();

    let selectedWaveId = $state<string | null>(null);

    const activeWave = $derived(
        wavesData.find((w) => w.id === selectedWaveId) ?? wavesData[0],
    );

    const iconComponents: Record<MilestoneIcon, typeof UserPlus> = {
        'user-plus': UserPlus,
        'file-up': FileUp,
        'user-check': UserCheck,
        'calendar-days': CalendarDays,
        'id-card': IdCard,
        'play-circle': PlayCircle,
        'book-open': BookOpen,
        'clipboard-check': ClipboardCheck,
        award: Award,
        'graduation-cap': GraduationCap,
    };
</script>

<section
    id="timeline-gelombang"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div>
                <h2
                    class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
                >
                    Timeline Gelombang Pendaftaran
                </h2>
                <p class="mt-1 text-sm text-[var(--bbp-muted)]">
                    Baca tahapan berurutan dari kiri ke kanan, lalu lanjut ke baris berikutnya.
                </p>
            </div>

            <div
                role="tablist"
                aria-label="Pilihan gelombang pendaftaran"
                class="flex flex-wrap gap-2"
            >
                {#each wavesData as wave (wave.id)}
                    {@const isActive = wave.id === activeWave?.id}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onclick={() => (selectedWaveId = wave.id)}
                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-3.5 text-sm font-semibold transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)] {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : 'border-[var(--bbp-border)] bg-[var(--bbp-surface)] text-[var(--bbp-text)] hover:border-[var(--bbp-blue)]'}"
                    >
                        <span>{wave.name}</span>
                        <span
                            class="rounded px-1.5 py-0.5 text-xs {isActive
                                ? 'bg-white/20 text-white'
                                : 'bg-[var(--bbp-gold-soft)] text-[var(--bbp-gold)]'}"
                        >
                            {wave.status}
                        </span>
                    </button>
                {/each}
            </div>
        </div>

        <div
            class="mt-6 rounded-2xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-5 sm:p-6"
        >
            {#key activeWave.id}
                <div in:fly={{ y: 6, duration: 220, easing: cubicOut }}>
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--bbp-border)] pb-4"
                    >
                        <h3 class="text-base font-bold text-[var(--bbp-navy)] sm:text-lg">
                            {activeWave.name}: {activeWave.period}
                        </h3>
                        <span class="rounded-md bg-[var(--bbp-bg)] px-2.5 py-1 text-xs font-semibold text-[var(--bbp-muted)] sm:text-sm">
                            {activeWave.quotaNote}
                        </span>
                    </div>

                    <ol class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {#each activeWave.milestones as item, idx (item.stage)}
                            {@const Icon = iconComponents[item.icon]}
                            {@const computedStatus = resolveMilestoneStatus(item.date, item.status)}
                            {@const isLastInRow = (idx + 1) % 4 === 0}
                            {@const isLastItem = idx === activeWave.milestones.length - 1}
                            <li class="relative flex flex-col">
                                <div
                                    class="flex flex-1 flex-col justify-between rounded-xl border bg-[var(--bbp-bg)] p-4 shadow-xs transition-colors {computedStatus ===
                                    'active'
                                        ? 'border-[#0B3D91] ring-1 ring-[#0B3D91]/25'
                                        : computedStatus === 'completed'
                                          ? 'border-emerald-500/50'
                                          : 'border-[var(--bbp-border)]'}"
                                >
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    aria-hidden="true"
                                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg {computedStatus ===
                                                    'completed'
                                                        ? 'bg-emerald-600 text-white'
                                                        : computedStatus === 'active'
                                                          ? 'bg-[#0B3D91] text-white'
                                                          : 'border border-[var(--bbp-border)] bg-[var(--bbp-surface)] text-[var(--bbp-navy)]'}"
                                                >
                                                    <Icon class="size-4" />
                                                </span>
                                                <span class="text-xs font-extrabold tracking-wide text-[var(--bbp-muted)] tabular-nums">
                                                    TAHAP {String(idx + 1).padStart(2, '0')}
                                                </span>
                                            </div>

                                            {#if computedStatus === 'completed'}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                                >
                                                    <CheckCircle2 class="size-3" aria-hidden="true" />
                                                    Selesai
                                                </span>
                                            {:else if computedStatus === 'active'}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-300"
                                                >
                                                    <Loader2 class="size-3 animate-spin" aria-hidden="true" />
                                                    Aktif
                                                </span>
                                            {:else}
                                                <span
                                                    class="rounded bg-[var(--bbp-surface)] px-2 py-0.5 text-[11px] font-medium text-[var(--bbp-muted)]"
                                                >
                                                    Terjadwal
                                                </span>
                                            {/if}
                                        </div>

                                        <h4 class="mt-3 text-sm font-bold leading-snug text-[var(--bbp-text)]">
                                            {item.stage}
                                        </h4>
                                        <p class="mt-1.5 text-xs leading-relaxed text-[var(--bbp-muted)]">
                                            {item.detail}
                                        </p>
                                    </div>

                                    <div
                                        class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-md border border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-2.5 py-1 text-xs font-semibold text-[var(--bbp-navy)]"
                                    >
                                        <Calendar class="size-3.5 shrink-0" aria-hidden="true" />
                                        <span>{item.date}</span>
                                    </div>
                                </div>

                                {#if !isLastInRow && !isLastItem}
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none absolute top-1/2 -right-3 z-10 hidden size-5 -translate-y-1/2 items-center justify-center rounded-full border border-[var(--bbp-border)] bg-[var(--bbp-surface)] text-[var(--bbp-navy)] lg:flex"
                                    >
                                        <ChevronRight class="size-3.5" />
                                    </span>
                                {/if}
                            </li>
                        {/each}
                    </ol>
                </div>
            {/key}
        </div>
    </div>
</section>
