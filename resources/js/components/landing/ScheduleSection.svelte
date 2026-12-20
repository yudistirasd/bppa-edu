<script lang="ts">
    import { cubicOut } from 'svelte/easing';
    import { fly } from 'svelte/transition';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Clock from '@lucide/svelte/icons/clock';
    import Info from '@lucide/svelte/icons/info';
    import {
        offlineSchedules as defaultSchedules,
        scheduleInfo as defaultScheduleInfo,
        type ClassSchedule,
        type ScheduleInfo,
    } from '@/data/landing';

    let {
        schedules = defaultSchedules,
        info = defaultScheduleInfo,
    }: {
        schedules?: ClassSchedule[];
        info?: ScheduleInfo;
    } = $props();

    let selectedCourseId = $state<string>('all');

    const visibleSchedules = $derived(
        selectedCourseId === 'all'
            ? schedules
            : schedules.filter((item) => item.id === selectedCourseId),
    );
</script>

<section
    id="jadwal-kelas"
    data-landing-section
    class="border-b border-(--bbp-border) bg-(--bbp-surface) py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
        >
            <div class="max-w-2xl">
                <p
                    class="text-xs font-semibold uppercase tracking-wide text-(--bbp-navy)"
                >
                    {info.period}
                </p>
                <h2
                    class="mt-1 text-2xl font-bold tracking-tight text-(--bbp-text) sm:text-3xl"
                >
                    Jadwal Kelas Reguler (Offline)
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-(--bbp-muted) sm:text-base">
                    {info.requirement} Pilih 1 sesi pada Pertemuan ke-1
                    (Senin - Jum'at) dan ikuti Pertemuan ke-2 di hari Sabtu.
                </p>
            </div>

            <div
                role="tablist"
                aria-label="Filter jadwal berdasarkan kelas"
                class="flex flex-wrap gap-2"
            >
                <button
                    type="button"
                    role="tab"
                    aria-selected={selectedCourseId === 'all'}
                    onclick={() => (selectedCourseId = 'all')}
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-md border px-3.5 text-sm font-semibold transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) {selectedCourseId ===
                    'all'
                        ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                        : 'border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-text) hover:border-(--bbp-blue)'}"
                >
                    Semua Kelas
                </button>
                {#each schedules as item (item.id)}
                    {@const isActive = selectedCourseId === item.id}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onclick={() => (selectedCourseId = item.id)}
                        class="inline-flex min-h-11 cursor-pointer items-center rounded-md border px-3.5 text-sm font-semibold transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) {isActive
                            ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                            : 'border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-text) hover:border-(--bbp-blue)'}"
                    >
                        {item.course}
                    </button>
                {/each}
            </div>
        </div>

        {#key selectedCourseId}
            <div
                in:fly={{ y: 6, duration: 220, easing: cubicOut }}
                class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                {#each visibleSchedules as item (item.id)}
                    <article
                        class="flex flex-col justify-between rounded-xl border border-(--bbp-border) bg-(--bbp-bg) p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <div>
                            <div
                                class="flex items-center justify-between gap-3 border-b border-(--bbp-border) pb-3.5"
                            >
                                <h3
                                    class="text-lg font-bold text-(--bbp-navy)"
                                >
                                    {item.course}
                                </h3>
                                <span
                                    class="inline-flex shrink-0 items-center gap-1 rounded bg-(--bbp-gold-soft) px-2.5 py-1 text-xs font-semibold text-(--bbp-gold)"
                                >
                                    <CalendarDays
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {item.session1Day} &amp; {item.session2Day}
                                </span>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div>
                                    <div
                                        class="flex items-center justify-between gap-2 text-xs"
                                    >
                                        <span
                                            class="font-semibold uppercase tracking-wide text-(--bbp-muted)"
                                        >
                                            Pertemuan ke-1 ({item.session1Day})
                                        </span>
                                        <span
                                            class="font-medium text-(--bbp-navy)"
                                        >
                                            Pilih 1 sesi
                                        </span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        {#each item.session1Slots as slot (slot)}
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-2.5 py-1.5 text-xs font-semibold text-(--bbp-text)"
                                            >
                                                <Clock
                                                    class="size-3.5 text-(--bbp-navy)"
                                                    aria-hidden="true"
                                                />
                                                {slot}
                                            </span>
                                        {/each}
                                    </div>
                                </div>

                                <div
                                    class="rounded-lg border border-(--bbp-border) bg-(--bbp-surface) p-3"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2 text-xs"
                                    >
                                        <span
                                            class="font-semibold uppercase tracking-wide text-(--bbp-muted)"
                                        >
                                            Pertemuan ke-2 ({item.session2Day})
                                        </span>
                                        <span
                                            class="font-semibold text-(--bbp-gold)"
                                        >
                                            Jadwal tetap
                                        </span>
                                    </div>
                                    <p
                                        class="mt-1.5 inline-flex items-center gap-1.5 text-sm font-bold text-(--bbp-text)"
                                    >
                                        <Clock
                                            class="size-4 text-(--bbp-navy)"
                                            aria-hidden="true"
                                        />
                                        {item.session2Time}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </article>
                {/each}
            </div>
        {/key}

        <div
            class="mt-6 flex items-start gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-bg) p-4 text-sm text-(--bbp-muted)"
        >
            <Info
                class="mt-0.5 size-4 shrink-0 text-(--bbp-navy)"
                aria-hidden="true"
            />
            <p>
                <strong class="text-(--bbp-text)">Catatan Fleksibilitas:</strong>
                {info.flexibilityNote}
            </p>
        </div>
    </div>
</section>
