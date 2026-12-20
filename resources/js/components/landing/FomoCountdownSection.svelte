<script lang="ts">
    import { onMount } from 'svelte';
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CalendarClock from '@lucide/svelte/icons/calendar-clock';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Users from '@lucide/svelte/icons/users';
    import {
        announcement as defaultAnnouncement,
        type AnnouncementData,
        type Wave,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    let {
        isAuthenticated = false,
        announcementData = defaultAnnouncement,
        activeWave,
    }: {
        isAuthenticated?: boolean;
        announcementData?: AnnouncementData;
        activeWave?: Wave;
    } = $props();

    interface CountdownState {
        days: string;
        hours: string;
        minutes: string;
        seconds: string;
        expired: boolean;
    }

    let countdown = $state<CountdownState | null>(null);

    function computeRemaining(): CountdownState | null {
        const targetMs = new Date(announcementData.targetIsoDate).getTime();
        if (Number.isNaN(targetMs)) {
            return null;
        }
        const diff = targetMs - Date.now();
        if (diff <= 0) {
            return {
                days: '00',
                hours: '00',
                minutes: '00',
                seconds: '00',
                expired: true,
            };
        }
        const pad = (n: number) => String(n).padStart(2, '0');
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const minutes = Math.floor((diff / (1000 * 60)) % 60);
        const seconds = Math.floor((diff / 1000) % 60);
        return {
            days: pad(days),
            hours: pad(hours),
            minutes: pad(minutes),
            seconds: pad(seconds),
            expired: false,
        };
    }

    onMount(() => {
        countdown = computeRemaining();
        const timer = window.setInterval(() => {
            countdown = computeRemaining();
        }, 1_000);

        return () => window.clearInterval(timer);
    });

    const countdownUnits = $derived(
        countdown
            ? [
                  { label: 'Hari', value: countdown.days },
                  { label: 'Jam', value: countdown.hours },
                  { label: 'Menit', value: countdown.minutes },
                  { label: 'Detik', value: countdown.seconds },
              ]
            : [
                  { label: 'Hari', value: '--' },
                  { label: 'Jam', value: '--' },
                  { label: 'Menit', value: '--' },
                  { label: 'Detik', value: '--' },
              ],
    );
</script>

<section
    aria-label="Hitung mundur pendaftaran gelombang aktif"
    class="border-b border-[#082E70] bg-[#0B3D91] py-8 text-white sm:py-10"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="grid gap-6 rounded-2xl border border-amber-400/35 bg-[#072963] p-5 shadow-lg sm:p-7 lg:grid-cols-12 lg:items-center"
        >
            <div class="lg:col-span-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-amber-400 px-3 py-1 text-xs font-bold uppercase tracking-wide text-slate-950"
                    >
                        <span
                            class="size-2 animate-pulse rounded-full bg-red-600"
                            aria-hidden="true"
                        ></span>
                        {announcementData.badge} · Segera Ditutup
                    </span>
                    {#if activeWave?.quotaNote}
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold text-white"
                        >
                            <Users class="size-3.5 text-amber-300" aria-hidden="true" />
                            {activeWave.quotaNote}
                        </span>
                    {/if}
                </div>

                <h2 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    {#if countdown?.expired}
                        Pendaftaran Online {announcementData.badge} Telah Berakhir
                    {:else}
                        Jangan Kehabisan Kursi {announcementData.badge}
                    {/if}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-200">
                    {announcementData.text}
                    Daftarkan akun peserta sebelum periode ditutup agar bisa memilih jadwal kelas offline lebih awal.
                </p>

                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-200">
                    <span class="inline-flex items-center gap-1.5">
                        <CalendarClock class="size-4 text-amber-300" aria-hidden="true" />
                        {activeWave?.period ?? 'Jadwal resmi sesuai gelombang'}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <ShieldCheck class="size-4 text-amber-300" aria-hidden="true" />
                        Garansi dibimbing sampai bisa
                    </span>
                </div>
            </div>

            <div class="flex flex-col items-stretch gap-4 lg:col-span-6 lg:items-end">
                <div
                    class="grid w-full grid-cols-4 gap-2 sm:gap-3 lg:max-w-md"
                    aria-live="polite"
                    aria-label="Sisa waktu pendaftaran online"
                >
                    {#each countdownUnits as unit (unit.label)}
                        <div
                            class="flex flex-col items-center justify-center rounded-xl border border-amber-300/35 bg-[#0B3D91] px-2 py-3 text-center shadow-inner sm:py-4"
                        >
                            <span
                                class="text-2xl font-extrabold tracking-tight text-amber-300 tabular-nums sm:text-3xl lg:text-4xl"
                            >
                                {unit.value}
                            </span>
                            <span
                                class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-200 sm:text-xs"
                            >
                                {unit.label}
                            </span>
                        </div>
                    {/each}
                </div>

                <div class="flex w-full flex-col gap-2.5 sm:flex-row lg:max-w-md">
                    <Link
                        href={toUrl(isAuthenticated ? dashboard() : login())}
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg bg-amber-400 px-5 text-sm font-bold text-slate-950 transition-colors hover:bg-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <span>{isAuthenticated ? 'Buka Portal Peserta' : 'Amankan Kursi Sekarang'}</span>
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                    <Link
                        href="/jadwal"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/35 bg-white/10 px-4 text-sm font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        Lihat Jadwal
                    </Link>
                </div>
            </div>
        </div>
    </div>
</section>
