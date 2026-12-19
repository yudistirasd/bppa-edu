<script lang="ts">
    import { onMount } from 'svelte';
    import Megaphone from '@lucide/svelte/icons/megaphone';
    import { announcement } from '@/data/landing';

    let countdownText = $state<string | null>(null);

    function computeRemaining(): string {
        const diff =
            new Date(announcement.targetIsoDate).getTime() - Date.now();
        if (diff <= 0) {
            return 'Periode sesuai jadwal lembaga';
        }
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        return `${days} hari ${hours} jam lagi`;
    }

    onMount(() => {
        countdownText = computeRemaining();
        const timer = window.setInterval(() => {
            countdownText = computeRemaining();
        }, 60_000);

        return () => window.clearInterval(timer);
    });
</script>

<div class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)]">
    <div
        class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-2.5 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"
    >
        <div class="flex items-start gap-2.5 sm:items-center">
            <span
                class="inline-flex shrink-0 items-center gap-1.5 rounded bg-[var(--bbp-gold-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--bbp-gold)]"
            >
                <Megaphone class="size-3.5" aria-hidden="true" />
                {announcement.badge}
            </span>
            <p class="text-[var(--bbp-text)]">
                {announcement.text}
                {#if countdownText}
                    <span class="font-semibold text-[var(--bbp-navy)]">
                        (Batas: {countdownText})
                    </span>
                {/if}
            </p>
        </div>
        <a
            href={announcement.ctaHref}
            class="inline-flex min-h-11 shrink-0 items-center font-semibold text-[var(--bbp-navy)] underline underline-offset-4 hover:text-[var(--bbp-blue)] sm:min-h-0"
        >
            {announcement.ctaLabel}
        </a>
    </div>
</div>
