<script lang="ts">
    import { onMount } from 'svelte';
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

<div class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)]">
    <div
        class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-2.5 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"
    >
        <div class="flex flex-wrap items-center gap-2.5">
            <span
                class="inline-flex shrink-0 items-center gap-1.5 rounded bg-[var(--bbp-gold-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--bbp-gold)]"
            >
                <Megaphone class="size-3.5" aria-hidden="true" />
                {announcementData.badge}
            </span>
            <p class="text-[var(--bbp-text)]">
                {announcementData.text}
            </p>
            {#if countdown}
                {#if countdown.expired}
                    <span class="text-xs font-semibold text-[var(--bbp-muted)]">
                        (Periode sesuai jadwal lembaga)
                    </span>
                {:else}
                    <span
                        class="inline-flex items-center gap-1 rounded-md border border-[var(--bbp-border)] bg-[var(--bbp-bg)] px-2 py-0.5 text-xs font-bold text-[var(--bbp-navy)] tabular-nums"
                        aria-label="Hitung mundur batas pendaftaran"
                    >
                        <span>{countdown.days}h</span>
                        <span class="text-[var(--bbp-muted)]">:</span>
                        <span>{countdown.hours}j</span>
                        <span class="text-[var(--bbp-muted)]">:</span>
                        <span>{countdown.minutes}m</span>
                        <span class="text-[var(--bbp-muted)]">:</span>
                        <span>{countdown.seconds}d</span>
                    </span>
                {/if}
            {/if}
        </div>
        <a
            href={announcementData.ctaHref}
            class="inline-flex min-h-11 shrink-0 items-center font-semibold text-[var(--bbp-navy)] underline underline-offset-4 hover:text-[var(--bbp-blue)] sm:min-h-0"
        >
            {announcementData.ctaLabel}
        </a>
    </div>
</div>
