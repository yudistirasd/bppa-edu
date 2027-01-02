<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Absensi', href: '/peserta/absensi' },
        ],
    };
</script>

<script lang="ts">
    import { onDestroy, onMount, untrack } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import QRCode from 'qrcode';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { formatDateTime } from '@/lib/registration';

    interface ActiveTokenData {
        token: string;
        qr_payload: string;
        expires_at: string;
    }

    interface AttendanceItem {
        id: string;
        attendance_date: string | null;
        checked_in_at: string | null;
        checked_out_at: string | null;
        scanned_by: string;
        checkout_scanned_by: string | null;
    }

    let {
        participant,
        todayStatus = { checked_in_at: null, checked_out_at: null },
        activeToken = null,
        attendances = [],
    }: {
        participant: { name: string; participant_code: string | null };
        todayStatus?: { checked_in_at: string | null; checked_out_at: string | null };
        activeToken?: ActiveTokenData | null;
        attendances?: AttendanceItem[];
    } = $props();

    let currentToken = $state<ActiveTokenData | null>(untrack(() => activeToken));
    let qrDataUrl = $state<string | null>(null);
    let generating = $state(false);
    let remainingSeconds = $state(0);
    let scanSuccessAt = $state<string | null>(null);

    let countdownTimer: ReturnType<typeof setInterval> | null = null;
    let pollTimer: ReturnType<typeof setInterval> | null = null;

    function formatTimeOnly(value: string | null): string {
        if (!value) return '—';
        return new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date(value));
    }

    function formatDateOnly(value: string | null): string {
        if (!value) return '-';
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }).format(new Date(value));
    }

    function csrfHeaders(): Record<string, string> {
        const headers: Record<string, string> = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        };
        const xsrfCookie = document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];
        const csrfMeta =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        if (xsrfCookie) {
            headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
        } else if (csrfMeta) {
            headers['X-CSRF-TOKEN'] = csrfMeta;
        }
        return headers;
    }

    function stopTimers(): void {
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function updateCountdown(): void {
        if (!currentToken) {
            remainingSeconds = 0;
            return;
        }
        const diffMs = new Date(currentToken.expires_at).getTime() - Date.now();
        remainingSeconds = Math.max(0, Math.floor(diffMs / 1000));
        if (remainingSeconds <= 0) {
            stopTimers();
        }
    }

    async function renderQrImage(payload: string): Promise<void> {
        try {
            qrDataUrl = await QRCode.toDataURL(payload, {
                width: 280,
                margin: 2,
                color: {
                    dark: '#0B3D91',
                    light: '#FFFFFF',
                },
            });
        } catch {
            qrDataUrl = null;
            toast.error('Gagal merender gambar QR Code.');
        }
    }

    async function checkTokenStatus(): Promise<void> {
        if (!currentToken) return;
        try {
            const response = await fetch(
                `/peserta/absensi/status?token=${encodeURIComponent(currentToken.token)}`,
                { headers: { Accept: 'application/json' } },
            );
            if (!response.ok) return;
            const data = (await response.json()) as {
                status: 'active' | 'used' | 'expired' | 'not_found';
                used_at?: string;
            };
            if (data.status === 'used') {
                stopTimers();
                scanSuccessAt = data.used_at ?? new Date().toISOString();
                currentToken = null;
                qrDataUrl = null;
                toast.success('Absensi Anda berhasil dicatat!');
                router.reload({ only: ['attendances', 'activeToken', 'todayStatus'] });
            } else if (data.status === 'expired') {
                remainingSeconds = 0;
                stopTimers();
            }
        } catch {
            // Ignore transient polling errors.
        }
    }

    function startTrackingToken(): void {
        stopTimers();
        updateCountdown();
        if (remainingSeconds > 0) {
            countdownTimer = setInterval(updateCountdown, 1000);
            pollTimer = setInterval(() => {
                void checkTokenStatus();
            }, 3000);
        }
    }

    async function generateQr(): Promise<void> {
        generating = true;
        scanSuccessAt = null;
        try {
            const response = await fetch('/peserta/absensi/token', {
                method: 'POST',
                headers: csrfHeaders(),
                body: JSON.stringify({}),
            });

            if (!response.ok) {
                toast.error('Gagal membuat QR Code absensi.');
                return;
            }

            const data = (await response.json()) as ActiveTokenData;
            currentToken = data;
            await renderQrImage(data.qr_payload);
            startTrackingToken();
            toast.success('QR Code absensi aktif selama 5 menit.');
        } catch {
            toast.error('Terjadi kesalahan jaringan saat membuat QR Code.');
        } finally {
            generating = false;
        }
    }

    const formattedCountdown = $derived.by(() => {
        const mins = Math.floor(remainingSeconds / 60);
        const secs = remainingSeconds % 60;
        return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    });

    const isCompletedToday = $derived(
        Boolean(todayStatus.checked_in_at && todayStatus.checked_out_at),
    );

    onMount(() => {
        if (currentToken) {
            void renderQrImage(currentToken.qr_payload);
            startTrackingToken();
        }
    });

    onDestroy(() => {
        stopTimers();
    });
</script>

<AppHead title="Absensi Siswa" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div class="rounded-xl border border-[#082E70] bg-[#0B3D91] p-5 text-white shadow-sm">
        <span class="inline-flex rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">
            Presensi QR Code
        </span>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight">Absensi Siswa</h1>
        <p class="mt-1 text-sm text-slate-200">
            Tunjukkan QR Code kepada admin. Scan pertama dicatat sebagai <strong>Masuk</strong> dan scan kedua di hari yang sama otomatis dicatat sebagai <strong>Pulang</strong>.
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-12">
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 lg:col-span-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-(--bbp-navy)">QR Code Kehadiran</h2>
                    <p class="text-xs text-(--bbp-muted)">
                        {participant.name}
                        {#if participant.participant_code}
                            · <span class="font-mono font-semibold">{participant.participant_code}</span>
                        {/if}
                    </p>
                </div>
                <QrCode class="size-5 shrink-0 text-(--bbp-navy)" aria-hidden="true" />
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) px-3 py-2 text-xs">
                {#if isCompletedToday}
                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 dark:text-emerald-300">
                        <CheckCircle2 class="size-4" aria-hidden="true" />
                        Hari ini lengkap: Masuk {formatTimeOnly(todayStatus.checked_in_at)} · Pulang {formatTimeOnly(todayStatus.checked_out_at)}
                    </span>
                {:else if todayStatus.checked_in_at}
                    <span class="inline-flex items-center gap-1.5 font-semibold text-amber-700 dark:text-amber-300">
                        <Clock class="size-4" aria-hidden="true" />
                        Sudah Masuk ({formatTimeOnly(todayStatus.checked_in_at)}) — Scan berikutnya untuk Absen Pulang
                    </span>
                {:else}
                    <span class="text-(--bbp-muted)">
                        Status hari ini: <strong class="text-(--bbp-text)">Belum Absen Masuk</strong>
                    </span>
                {/if}
            </div>

            <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-(--bbp-border) bg-(--bbp-bg) p-5 text-center">
                {#if scanSuccessAt}
                    <div class="flex flex-col items-center gap-2 py-6">
                        <CheckCircle2 class="size-12 text-emerald-600" aria-hidden="true" />
                        <p class="text-base font-bold text-emerald-700 dark:text-emerald-300">
                            Absensi Berhasil Dicatat!
                        </p>
                        <p class="text-xs text-(--bbp-muted)">
                            Waktu scan: {formatDateTime(scanSuccessAt)}
                        </p>
                    </div>
                {:else if currentToken && remainingSeconds > 0 && qrDataUrl}
                    <div class="rounded-xl border border-(--bbp-border) bg-white p-3 shadow-xs">
                        <img
                            src={qrDataUrl}
                            alt="QR Code Absensi Siswa"
                            class="size-56 object-contain"
                        />
                    </div>
                    <div class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                        <Clock class="size-3.5" aria-hidden="true" />
                        Berlaku {formattedCountdown} (1x Scan)
                    </div>
                {:else if currentToken && remainingSeconds <= 0}
                    <div class="flex flex-col items-center gap-2 py-6">
                        <Clock class="size-10 text-amber-600" aria-hidden="true" />
                        <p class="text-sm font-semibold text-(--bbp-text)">
                            QR Code Sudah Kedaluwarsa
                        </p>
                        <p class="text-xs text-(--bbp-muted)">
                            Batas waktu 5 menit telah habis. Silakan buat QR Code baru.
                        </p>
                    </div>
                {:else}
                    <div class="flex flex-col items-center gap-2 py-6">
                        <QrCode class="size-10 text-(--bbp-muted)" aria-hidden="true" />
                        <p class="text-sm font-semibold text-(--bbp-text)">
                            {isCompletedToday ? 'Absensi Hari Ini Sudah Lengkap' : 'Belum Ada QR Code Aktif'}
                        </p>
                        <p class="text-xs text-(--bbp-muted)">
                            {isCompletedToday
                                ? 'Anda sudah melakukan scan masuk dan scan pulang hari ini.'
                                : 'Klik tombol di bawah untuk membuat QR Code absensi (berlaku 5 menit).'}
                        </p>
                    </div>
                {/if}
            </div>

            <div class="mt-4">
                <Button
                    type="button"
                    class="w-full gap-2 bg-[#0B3D91] text-white hover:bg-[#082E70]"
                    disabled={isCompletedToday}
                    loading={generating}
                    loadingText="Membuat QR Code..."
                    onclick={generateQr}
                >
                    <RefreshCw class="size-4" aria-hidden="true" />
                    {currentToken && remainingSeconds > 0 ? 'Buat Ulang QR Code' : 'Buat QR Code Absensi'}
                </Button>
            </div>
        </div>

        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-5 lg:col-span-7">
            <h2 class="text-base font-bold text-(--bbp-navy)">Riwayat Absensi Saya</h2>
            <p class="text-xs text-(--bbp-muted)">
                Rekap scan masuk dan scan pulang per hari.
            </p>

            {#if attendances.length === 0}
                <div class="mt-4 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-8 text-center text-sm text-(--bbp-muted)">
                    Belum ada riwayat absensi.
                </div>
            {:else}
                <div class="mt-4 overflow-x-auto rounded-lg border border-(--bbp-border)">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-(--bbp-border) bg-(--bbp-bg) text-xs font-semibold text-(--bbp-muted)">
                            <tr>
                                <th class="px-3.5 py-2.5">Tanggal</th>
                                <th class="px-3.5 py-2.5">Scan Masuk</th>
                                <th class="px-3.5 py-2.5">Scan Pulang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-(--bbp-border)/70">
                            {#each attendances as item (item.id)}
                                <tr class="hover:bg-(--bbp-bg)/60">
                                    <td class="px-3.5 py-2.5 text-xs font-semibold text-(--bbp-text) whitespace-nowrap">
                                        {formatDateOnly(item.attendance_date ?? item.checked_in_at)}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-xs">
                                        {#if item.checked_in_at}
                                            <p class="font-semibold text-emerald-700 dark:text-emerald-300">
                                                {formatTimeOnly(item.checked_in_at)}
                                            </p>
                                            <p class="text-[11px] text-(--bbp-muted)">
                                                Oleh {item.scanned_by}
                                            </p>
                                        {:else}
                                            <span class="text-(--bbp-muted)">—</span>
                                        {/if}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-xs">
                                        {#if item.checked_out_at}
                                            <p class="font-semibold text-sky-700 dark:text-sky-300">
                                                {formatTimeOnly(item.checked_out_at)}
                                            </p>
                                            <p class="text-[11px] text-(--bbp-muted)">
                                                Oleh {item.checkout_scanned_by ?? 'Admin'}
                                            </p>
                                        {:else}
                                            <span class="text-(--bbp-muted)">Belum pulang</span>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}
        </div>
    </div>
</div>
