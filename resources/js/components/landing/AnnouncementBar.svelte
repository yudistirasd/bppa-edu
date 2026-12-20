<script lang="ts">
    import { onMount } from 'svelte';
    import { Link } from '@inertiajs/svelte';
    import Megaphone from '@lucide/svelte/icons/megaphone';
    import {
        announcement as defaultAnnouncement,
        type AnnouncementData,
    } from '@/data/landing';

    let {
        announcementData = defaultAnnouncement,
    }: {
        announcementData?: AnnouncementData;
    } = $props();

    interface CountdownState {
        days: string;
        hours: string;
        minutes: string;
        seconds: string;
        expired: boolean;
    }

    let countdown = $state<CountdownState | null>(null);
    const resolvedCtaHref = $derived(
        announcementData.ctaHref?.startsWith('#')
            ? '/jadwal'
            : (announcementData.ctaHref || '/jadwal'),
    );

    function computeRemaining(): CountdownState | null {
        const targetMs = new Date(announcementData.targetIsoDate).getTime();
        if (Number.isNaN(targetMs)) {
            return null;
        }
        const diff = targetMs - Date.now();
        if (diff <= 0) {
            return { days: '00', hours: '00', minutes: '00', seconds: '00', expired: true };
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
</script>

<div class="border-b border-amber-500/40 bg-[#072255] text-white">
    <div
        class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8"
    >
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <span
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-slate-950"
            >
                <span class="size-1.5 animate-pulse rounded-full bg-red-600" aria-hidden="true"></span>
                <Megaphone class="size-3.5" aria-hidden="true" />
                {announcementData.badge}
            </span>

            <p class="hidden text-xs font-medium text-slate-100 md:block">
                {announcementData.text}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            {#if countdown && !countdown.expired}
                <span
                    class="inline-flex shrink-0 items-center gap-1 rounded-md border border-amber-400/50 bg-[#0B3D91] px-2.5 py-0.5 text-xs font-extrabold tracking-tight text-amber-300 tabular-nums"
                    aria-label="Hitung mundur batas pendaftaran"
                >
                    <span>{countdown.days}H</span>
                    <span class="text-white/50">:</span>
                    <span>{countdown.hours}J</span>
                    <span class="text-white/50">:</span>
                    <span>{countdown.minutes}M</span>
                    <span class="text-white/50">:</span>
                    <span>{countdown.seconds}D</span>
                </span>
            {:else if countdown?.expired}
                <span class="text-xs font-medium text-amber-200">
                    Periode pendaftaran sesuai jadwal lembaga
                </span>
            {/if}

            <Link
                href={resolvedCtaHref}
                class="shrink-0 text-xs font-bold text-amber-300 underline underline-offset-4 transition-colors hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            >
                {announcementData.ctaLabel}
            </Link>
        </div>
    </div>
</div>
