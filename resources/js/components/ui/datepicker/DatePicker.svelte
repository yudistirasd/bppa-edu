<script lang="ts">
    import { DatePicker as SvelteDatePicker } from '@svelte-plugins/datepicker';
    import Calendar from '@lucide/svelte/icons/calendar';
    import Clock from '@lucide/svelte/icons/clock';

    interface Props {
        mode?: 'datetime' | 'range';
        value?: string;
        placeholder?: string;
        onChange: (value: string) => void;
    }

    let {
        mode = 'range',
        value = '',
        placeholder = 'Pilih tanggal...',
        onChange,
    }: Props = $props();

    const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const FULL_MONTHS = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];
    const DOW_LABELS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const HOURS_24 = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
    const MINUTES_60 = Array.from({ length: 60 }, (_, i) => String(i).padStart(2, '0'));
    const MONTH_MAP: Record<string, number> = {
        jan: 0, januari: 0,
        feb: 1, februari: 1,
        mar: 2, maret: 2,
        apr: 3, april: 3,
        mei: 4, may: 4,
        jun: 5, juni: 5,
        jul: 6, juli: 6,
        agu: 7, agustus: 7, aug: 7,
        sep: 8, september: 8,
        okt: 9, oktober: 9, oct: 9,
        nov: 10, november: 10,
        des: 11, desember: 11, dec: 11,
    };

    function parseIndoRange(text: string | undefined): { start: Date | null; end: Date | null } {
        if (!text) return { start: null, end: null };
        const clean = text.trim();

        let m = clean.match(/^(\d{1,2})\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
        if (m) {
            const mon = MONTH_MAP[m[3].toLowerCase()];
            const yr = Number(m[4]);
            if (mon !== undefined) {
                return { start: new Date(yr, mon, Number(m[1])), end: new Date(yr, mon, Number(m[2])) };
            }
        }

        m = clean.match(/^(\d{1,2})\s+([A-Za-z]+)\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
        if (m) {
            const mon1 = MONTH_MAP[m[2].toLowerCase()];
            const mon2 = MONTH_MAP[m[4].toLowerCase()];
            const yr = Number(m[5]);
            if (mon1 !== undefined && mon2 !== undefined) {
                return { start: new Date(yr, mon1, Number(m[1])), end: new Date(yr, mon2, Number(m[3])) };
            }
        }

        m = clean.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
        if (m) {
            const mon1 = MONTH_MAP[m[2].toLowerCase()];
            const mon2 = MONTH_MAP[m[5].toLowerCase()];
            if (mon1 !== undefined && mon2 !== undefined) {
                return {
                    start: new Date(Number(m[3]), mon1, Number(m[1])),
                    end: new Date(Number(m[6]), mon2, Number(m[4])),
                };
            }
        }

        m = clean.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
        if (m) {
            const mon = MONTH_MAP[m[2].toLowerCase()];
            if (mon !== undefined) {
                const d = new Date(Number(m[3]), mon, Number(m[1]));
                return { start: d, end: d };
            }
        }

        m = clean.match(/^([A-Za-z]+)(?:\s+(\d{4}))?\s*-\s*([A-Za-z]+)\s+(\d{4})$/);
        if (m) {
            const mon1 = MONTH_MAP[m[1].toLowerCase()];
            const mon2 = MONTH_MAP[m[3].toLowerCase()];
            const yr2 = Number(m[4]);
            const yr1 = m[2] ? Number(m[2]) : yr2;
            if (mon1 !== undefined && mon2 !== undefined) {
                return { start: new Date(yr1, mon1, 1), end: new Date(yr2, mon2, 1) };
            }
        }

        return { start: null, end: null };
    }

    function formatIndoRange(start: Date | null, end: Date | null): string {
        if (!start) return '';
        const sy = start.getFullYear();
        const sm = start.getMonth();
        const sd = String(start.getDate()).padStart(2, '0');
        const sMon = SHORT_MONTHS[sm];

        if (!end) {
            return `${sd} ${sMon} ${sy}`;
        }

        const ey = end.getFullYear();
        const em = end.getMonth();
        const ed = String(end.getDate()).padStart(2, '0');
        const eMon = SHORT_MONTHS[em];

        if (sy === ey && sm === em && sd === ed) {
            return `${sd} ${sMon} ${sy}`;
        }
        if (sy === ey && sm === em) {
            return `${sd} - ${ed} ${sMon} ${sy}`;
        }
        if (sy === ey) {
            return `${sd} ${sMon} - ${ed} ${eMon} ${sy}`;
        }
        return `${sd} ${sMon} ${sy} - ${ed} ${eMon} ${ey}`;
    }

    function formatDateTime24(d: Date | null, hour: string, minute: string): string {
        if (!d) return '';
        const dd = String(d.getDate()).padStart(2, '0');
        const mon = SHORT_MONTHS[d.getMonth()];
        return `${dd} ${mon} ${d.getFullYear()}, ${hour}:${minute}`;
    }

    let containerEl = $state<HTMLDivElement | null>(null);
    let isOpen = $state(false);
    let startDate = $state<Date | number | null>(null);
    let endDate = $state<Date | number | null>(null);
    let selectedHour = $state('00');
    let selectedMinute = $state('00');

    $effect(() => {
        if (mode === 'datetime') {
            if (!value) {
                startDate = null;
                selectedHour = '00';
                selectedMinute = '00';
                return;
            }
            const d = new Date(value);
            if (!Number.isNaN(d.getTime())) {
                startDate = d;
                selectedHour = String(d.getHours()).padStart(2, '0');
                selectedMinute = String(d.getMinutes()).padStart(2, '0');
            }
        } else {
            const parsed = parseIndoRange(value);
            startDate = parsed.start;
            endDate = parsed.end;
        }
    });

    function toDateObj(val: Date | number | null | undefined): Date | null {
        if (!val) return null;
        const d = val instanceof Date ? val : new Date(val);
        return Number.isNaN(d.getTime()) ? null : d;
    }

    function emitDateTime(dateVal: Date | number | null, hour: string, minute: string): void {
        const d = toDateObj(dateVal);
        if (!d) return;
        const combined = new Date(d.getFullYear(), d.getMonth(), d.getDate(), Number(hour), Number(minute), 0);
        onChange(combined.toISOString());
    }

    function handleDateChange(event: {
        startDate?: Date | number | null;
        endDate?: Date | number | null;
    }): void {
        if (mode === 'datetime') {
            const d = toDateObj(event.startDate ?? startDate);
            if (d) {
                emitDateTime(d, selectedHour, selectedMinute);
            }
        } else {
            const s = toDateObj(event.startDate ?? startDate);
            const e = toDateObj(event.endDate ?? endDate);
            if (s) {
                onChange(formatIndoRange(s, e));
            }
        }
    }

    function handleWindowClick(event: MouseEvent): void {
        if (!isOpen || mode !== 'datetime') return;
        if (containerEl && !containerEl.contains(event.target as Node)) {
            isOpen = false;
        }
    }

    function handleWindowKeydown(event: KeyboardEvent): void {
        if (isOpen && event.key === 'Escape') {
            isOpen = false;
        }
    }

    const displayValue = $derived(
        mode === 'datetime'
            ? formatDateTime24(toDateObj(startDate), selectedHour, selectedMinute)
            : value,
    );
</script>

<svelte:window onclick={handleWindowClick} onkeydown={handleWindowKeydown} />

<div bind:this={containerEl} class="ui-datepicker relative w-full">
    {#if mode === 'datetime'}
        <button
            type="button"
            onclick={() => (isOpen = !isOpen)}
            class="flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-md border bg-background px-3 text-left text-sm transition-colors hover:bg-accent/40"
        >
            <span class="truncate {displayValue ? 'text-foreground' : 'text-muted-foreground'}">
                {displayValue || placeholder}
            </span>
            <Calendar class="size-4 shrink-0 text-muted-foreground" />
        </button>

        {#if isOpen}
            <div class="ui-datepicker-inline absolute top-[calc(100%+4px)] left-0 z-50 overflow-hidden rounded-xl border bg-background shadow-lg">
                <SvelteDatePicker
                    alwaysShow={true}
                    isOpen={true}
                    bind:startDate
                    enableFutureDates={true}
                    includeFont={false}
                    monthLabels={FULL_MONTHS}
                    dowLabels={DOW_LABELS}
                    onDateChange={handleDateChange}
                />
                <div class="flex items-center justify-between gap-2 border-t bg-muted/20 px-3.5 py-2.5">
                    <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                        <Clock class="size-3.5" />
                        <span>Waktu (24J)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <select
                            aria-label="Jam (24H)"
                            value={selectedHour}
                            onchange={(e) => {
                                const h = (e.target as HTMLSelectElement).value;
                                selectedHour = h;
                                emitDateTime(startDate, h, selectedMinute);
                            }}
                            class="h-8 rounded-md border bg-background px-2 text-xs font-medium"
                        >
                            {#each HOURS_24 as h (h)}
                                <option value={h}>{h}</option>
                            {/each}
                        </select>
                        <span class="text-xs font-bold text-muted-foreground">:</span>
                        <select
                            aria-label="Menit"
                            value={selectedMinute}
                            onchange={(e) => {
                                const m = (e.target as HTMLSelectElement).value;
                                selectedMinute = m;
                                emitDateTime(startDate, selectedHour, m);
                            }}
                            class="h-8 rounded-md border bg-background px-2 text-xs font-medium"
                        >
                            {#each MINUTES_60 as m (m)}
                                <option value={m}>{m}</option>
                            {/each}
                        </select>
                        <button
                            type="button"
                            onclick={() => (isOpen = false)}
                            class="ml-1 inline-flex h-8 cursor-pointer items-center rounded-md bg-primary px-2.5 text-xs font-semibold text-primary-foreground hover:opacity-90"
                        >
                            OK
                        </button>
                    </div>
                </div>
            </div>
        {/if}
    {:else}
        <SvelteDatePicker
            bind:isOpen
            bind:startDate
            bind:endDate
            isRange={true}
            isMultipane={true}
            enableFutureDates={true}
            includeFont={false}
            monthLabels={FULL_MONTHS}
            dowLabels={DOW_LABELS}
            onDateChange={handleDateChange}
        >
            <button
                type="button"
                onclick={() => (isOpen = !isOpen)}
                class="flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-md border bg-background px-3 text-left text-sm transition-colors hover:bg-accent/40"
            >
                <span class="truncate {displayValue ? 'text-foreground' : 'text-muted-foreground'}">
                    {displayValue || placeholder}
                </span>
                <Calendar class="size-4 shrink-0 text-muted-foreground" />
            </button>
        </SvelteDatePicker>
    {/if}
</div>

<style>
    .ui-datepicker :global(.datepicker) {
        --datepicker-container-zindex: 50;
        --datepicker-container-background: var(--background, #fff);
        --datepicker-container-border: 1px solid var(--border, #e5e7eb);
        --datepicker-color: var(--foreground, #111827);
        --datepicker-state-active: #0b3d91;
        --datepicker-state-hover: rgba(11, 61, 145, 0.1);
        --datepicker-font-family: inherit;
    }

    .ui-datepicker-inline :global(.datepicker) {
        --datepicker-container-position: static;
        --datepicker-container-border: 0;
        --datepicker-container-border-radius: 0;
        --datepicker-container-box-shadow: none;
    }
</style>
