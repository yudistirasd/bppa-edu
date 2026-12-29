<script lang="ts">
    import Check from '@lucide/svelte/icons/check';

    let {
        sessions,
        perSessionFee,
        tuitionTotal,
        registrationFee,
        examFee = undefined,
        totalFee,
        grossTotal = undefined,
        discountPercent = 0,
        discountAmount = undefined,
        passingScore = undefined,
        title = 'Investasi Belajar',
        compact = false,
        class: className = '',
    }: {
        sessions: number;
        perSessionFee: string;
        tuitionTotal: string;
        registrationFee: string;
        examFee?: string | null;
        totalFee: string;
        grossTotal?: string | null;
        discountPercent?: number;
        discountAmount?: string | null;
        passingScore?: string | null;
        title?: string;
        compact?: boolean;
        class?: string;
    } = $props();

    const hasDiscount = $derived(discountPercent > 0);
</script>

<div
    class="rounded-xl border {compact ? 'p-3' : 'p-3.5'} {hasDiscount
        ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/25'
        : 'border-(--bbp-border) bg-(--bbp-surface)'} {className}"
>
    {#if hasDiscount}
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <span
                class="inline-flex items-center rounded-md bg-emerald-700 px-2 py-0.5 text-[11px] font-bold tracking-wide text-white"
            >
                {discountAmount ? `HEMAT ${discountAmount}` : `HEMAT ${discountPercent}%`}
            </span>
            {#if grossTotal}
                <span class="text-xs font-medium text-(--bbp-muted) line-through tabular-nums">
                    {grossTotal}
                </span>
            {/if}
        </div>
    {/if}

    <div class="flex items-baseline justify-between gap-2">
        <span class="text-xs font-semibold text-(--bbp-navy)">
            {title}
        </span>
        <span
            class="font-extrabold tracking-tight text-[#0B3D91] tabular-nums dark:text-sky-300 {compact
                ? 'text-xl'
                : 'text-2xl'}"
        >
            {totalFee}
        </span>
    </div>

    <div class="mt-2.5 border-t border-(--bbp-border) pt-2 {compact ? 'text-[11px]' : 'text-xs'}">
        <p class="mb-1.5 text-[11px] font-semibold text-(--bbp-muted)">
            Sudah termasuk:
        </p>
        <ul class="space-y-1">
            <li class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 text-(--bbp-text)">
                    <Check
                        class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                        aria-hidden="true"
                    />
                    {sessions}x pertemuan (@ {perSessionFee})
                </span>
                <span class="font-medium text-(--bbp-muted) tabular-nums">
                    {tuitionTotal}
                </span>
            </li>
            <li class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 text-(--bbp-text)">
                    <Check
                        class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                        aria-hidden="true"
                    />
                    Pendaftaran
                </span>
                <span class="font-medium text-(--bbp-muted) tabular-nums">
                    {registrationFee}
                </span>
            </li>
            {#if examFee}
                <li class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-(--bbp-text)">
                        <Check
                            class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                            aria-hidden="true"
                        />
                        Ujian &amp; sertifikat
                    </span>
                    <span class="font-medium text-(--bbp-muted) tabular-nums">
                        {examFee}
                    </span>
                </li>
            {/if}
            {#if passingScore}
                <li class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-(--bbp-text)">
                        <Check
                            class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                            aria-hidden="true"
                        />
                        Standar lulus
                    </span>
                    <span class="font-semibold text-(--bbp-navy)">
                        {passingScore}
                    </span>
                </li>
            {/if}
        </ul>
        {#if hasDiscount && grossTotal}
            <p
                class="mt-2 border-t border-(--bbp-border)/70 pt-2 text-[11px] font-semibold text-amber-800 dark:text-amber-300"
            >
                {discountAmount
                    ? `Pilih kelas per pertemuan lebih mahal ${discountAmount}.`
                    : 'Pilih kelas per pertemuan lebih mahal daripada paket.'}
            </p>
        {/if}
    </div>
</div>
