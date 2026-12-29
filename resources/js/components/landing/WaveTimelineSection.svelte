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
    import { resolveActiveWave, resolveWaveStatus } from '@/lib/wave-announcement';

    let {
        wavesData = defaultWaves,
    }: {
        wavesData?: Wave[];
    } = $props();

    let selectedWaveId = $state<string | null>(null);

    const activeWave = $derived(
        wavesData.find((w) => w.id === selectedWaveId) ??
            resolveActiveWave(wavesData) ??
            wavesData[0],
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
    class="border-b border-(--bbp-border) bg-(--bbp-bg) py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div>
                <h2
                    class="text-2xl font-bold tracking-tight text-(--bbp-text) sm:text-3xl"
                >
                    Timeline Gelombang Pendaftaran
                </h2>
                <p class="mt-1 text-sm text-(--bbp-muted)">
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
                    {@const waveStatus = resolveWaveStatus(wave)}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onclick={() => (selectedWaveId = wave.id)}
                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-3.5 text-sm font-semibold transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : 'border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) hover:border-(--bbp-blue)'}"
                    >
                        <span>{wave.name}</span>
                        <span
                            class="rounded px-1.5 py-0.5 text-xs {isActive
                                ? 'bg-white/20 text-white'
                                : 'bg-(--bbp-gold-soft) text-(--bbp-gold)'}"
                        >
                            {waveStatus}
                        </span>
                    </button>
                {/each}
            </div>
        </div>

        <div
            class="mt-6 rounded-2xl border border-(--bbp-border) bg-(--bbp-surface) p-5 sm:p-6"
        >
            {#key activeWave.id}
                <div in:fly={{ y: 6, duration: 220, easing: cubicOut }}>
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-(--bbp-border) pb-4"
                    >
                        <h3 class="text-base font-bold text-(--bbp-navy) sm:text-lg">
                            {activeWave.name}: {activeWave.period}
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <span class="size-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                Selesai
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                <span class="size-2 rounded-full bg-[#0B3D91]" aria-hidden="true"></span>
                                Berjalan
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                                Akan Berjalan
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <span class="size-2 rounded-full bg-slate-400" aria-hidden="true"></span>
                                Terjadwal
                            </span>
                            <span class="rounded-md bg-(--bbp-bg) px-2.5 py-1 text-xs font-semibold text-(--bbp-muted) sm:text-sm">
                                {activeWave.quotaNote}
                            </span>
                        </div>
                    </div>

                    <ol class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {#each activeWave.milestones as item, idx (item.stage)}
                            {@const Icon = iconComponents[item.icon]}
                            {@const computedStatus = resolveMilestoneStatus(item.date, item.status)}
                            {@const prevStatus = idx > 0 ? resolveMilestoneStatus(activeWave.milestones[idx - 1].date, activeWave.milestones[idx - 1].status) : 'completed'}
                            {@const isNextUpcoming = computedStatus === 'upcoming' && (prevStatus === 'active' || prevStatus === 'completed')}
                            {@const isLastInRow = (idx + 1) % 4 === 0}
                            {@const isLastItem = idx === activeWave.milestones.length - 1}
                            <li class="relative flex flex-col">
                                <div
                                    class="flex flex-1 flex-col justify-between rounded-xl border p-4 shadow-xs transition-colors {computedStatus === 'completed'
                                        ? 'border-emerald-300 bg-emerald-50/85 dark:border-emerald-800 dark:bg-emerald-950/35'
                                        : computedStatus === 'active'
                                          ? 'border-sky-400 bg-sky-50/90 ring-1 ring-[#0B3D91]/25 dark:border-sky-700 dark:bg-sky-950/40'
                                          : isNextUpcoming
                                            ? 'border-amber-300 bg-amber-50/80 dark:border-amber-800 dark:bg-amber-950/30'
                                            : 'border-slate-300 bg-slate-100/80 dark:border-slate-700 dark:bg-slate-900/45'}"
                                >
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    aria-hidden="true"
                                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg {computedStatus === 'completed'
                                                        ? 'bg-emerald-600 text-white'
                                                        : computedStatus === 'active'
                                                          ? 'bg-[#0B3D91] text-white'
                                                          : isNextUpcoming
                                                            ? 'bg-amber-500 text-white'
                                                            : 'bg-slate-400 text-white dark:bg-slate-600'}"
                                                >
                                                    <Icon class="size-4" />
                                                </span>
                                                <span class="text-xs font-extrabold tracking-wide text-(--bbp-muted) tabular-nums">
                                                    TAHAP {String(idx + 1).padStart(2, '0')}
                                                </span>
                                            </div>

                                            {#if computedStatus === 'completed'}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded bg-emerald-200/80 px-2 py-0.5 text-[11px] font-semibold text-emerald-900 dark:bg-emerald-900/70 dark:text-emerald-200"
                                                >
                                                    <CheckCircle2 class="size-3" aria-hidden="true" />
                                                    Selesai
                                                </span>
                                            {:else if computedStatus === 'active'}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded bg-sky-200/80 px-2 py-0.5 text-[11px] font-semibold text-sky-900 dark:bg-sky-900/70 dark:text-sky-200"
                                                >
                                                    <Loader2 class="size-3 animate-spin" aria-hidden="true" />
                                                    Berjalan
                                                </span>
                                            {:else if isNextUpcoming}
                                                <span
                                                    class="rounded bg-amber-200/90 px-2 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-900/70 dark:text-amber-200"
                                                >
                                                    Akan Berjalan
                                                </span>
                                            {:else}
                                                <span
                                                    class="rounded bg-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                >
                                                    Terjadwal
                                                </span>
                                            {/if}
                                        </div>

                                        <h4 class="mt-3 text-sm font-bold leading-snug text-(--bbp-text)">
                                            {item.stage}
                                        </h4>
                                        <p class="mt-1.5 text-xs leading-relaxed text-(--bbp-muted)">
                                            {item.detail}
                                        </p>
                                    </div>

                                    <div
                                        class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold {computedStatus === 'completed'
                                            ? 'border-emerald-300 bg-white/80 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200'
                                            : computedStatus === 'active'
                                              ? 'border-sky-300 bg-white/80 text-[#0B3D91] dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200'
                                              : isNextUpcoming
                                                ? 'border-amber-300 bg-white/80 text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200'
                                                : 'border-slate-300 bg-white/70 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'}"
                                    >
                                        <Calendar class="size-3.5 shrink-0" aria-hidden="true" />
                                        <span>{item.date}</span>
                                    </div>
                                </div>

                                {#if !isLastInRow && !isLastItem}
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none absolute top-1/2 -right-3 z-10 hidden size-5 -translate-y-1/2 items-center justify-center rounded-full border border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-navy) lg:flex"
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
