<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Absensi Siswa', href: '/admin/absensi' },
        ],
    };
</script>

<script lang="ts">
    import { onDestroy, onMount, untrack } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import { Html5Qrcode } from 'html5-qrcode';
    import Camera from '@lucide/svelte/icons/camera';
    import CameraOff from '@lucide/svelte/icons/camera-off';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ScanQrCode from '@lucide/svelte/icons/scan-qr-code';
    import Search from '@lucide/svelte/icons/search';
    import Users from '@lucide/svelte/icons/users';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';

    interface AttendanceRecord {
        id: string;
        student_name: string;
        participant_code: string | null;
        photo_url: string | null;
        attendance_date: string | null;
        checked_in_at: string | null;
        checked_out_at: string | null;
        scanned_by: string;
        checkout_scanned_by: string | null;
    }

    interface CameraDevice {
        id: string;
        label: string;
    }

    let {
        attendances = [],
        todayCount = 0,
        filters,
    }: {
        attendances?: AttendanceRecord[];
        todayCount?: number;
        filters: { date: string; search: string };
    } = $props();

    let records = $state<AttendanceRecord[]>(untrack(() => attendances));
    let currentTodayCount = $state(untrack(() => todayCount));
    let manualToken = $state('');
    let search = $state(untrack(() => filters.search));
    let dateFilter = $state(untrack(() => filters.date));

    let scanner: Html5Qrcode | null = null;
    let cameras = $state<CameraDevice[]>([]);
    let selectedCameraId = $state('');
    let cameraActive = $state(false);
    let cameraLoading = $state(false);
    let scanningSubmit = $state(false);

    let lastResult = $state<{
        ok: boolean;
        action?: 'check_in' | 'check_out';
        message: string;
        attendance?: AttendanceRecord;
    } | null>(null);

    let lastDecodedPayload = '';
    let lastDecodedAt = 0;

    const SCANNER_ELEMENT_ID = 'admin-qr-reader';

    $effect(() => {
        records = attendances;
        currentTodayCount = todayCount;
    });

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

    async function submitScannedToken(rawPayload: string): Promise<void> {
        if (scanningSubmit || !rawPayload.trim()) return;
        scanningSubmit = true;

        try {
            const response = await fetch('/admin/absensi/scan', {
                method: 'POST',
                headers: csrfHeaders(),
                body: JSON.stringify({
                    token: rawPayload.trim(),
                }),
            });

            const data = (await response.json()) as {
                action?: 'check_in' | 'check_out';
                message?: string;
                attendance?: AttendanceRecord;
            };

            if (!response.ok || !data.attendance) {
                const msg = data.message ?? 'QR Code absensi tidak valid.';
                lastResult = { ok: false, message: msg };
                toast.error(msg);
                return;
            }

            const isNewTodayRow = !records.some((r) => r.id === data.attendance?.id);
            lastResult = {
                ok: true,
                action: data.action,
                message: data.message ?? 'Absensi berhasil dicatat.',
                attendance: data.attendance,
            };
            records = [data.attendance, ...records.filter((r) => r.id !== data.attendance?.id)];
            if (isNewTodayRow && data.action === 'check_in') {
                currentTodayCount += 1;
            }
            manualToken = '';
            toast.success(data.message ?? `Absensi ${data.attendance.student_name} berhasil dicatat.`);
        } catch {
            lastResult = { ok: false, message: 'Gagal menghubungi server saat memproses QR.' };
            toast.error('Gagal menghubungi server saat memproses QR.');
        } finally {
            scanningSubmit = false;
        }
    }

    async function startCamera(): Promise<void> {
        if (cameraActive || cameraLoading) return;
        cameraLoading = true;
        try {
            if (!scanner) {
                scanner = new Html5Qrcode(SCANNER_ELEMENT_ID);
            }

            if (cameras.length === 0) {
                const devices = await Html5Qrcode.getCameras();
                cameras = devices.map((d) => ({ id: d.id, label: d.label || 'Kamera' }));
                if (devices.length > 0 && !selectedCameraId) {
                    const backCam = devices.find((d) =>
                        /back|rear|environment/i.test(d.label),
                    );
                    selectedCameraId = (backCam ?? devices[0]).id;
                }
            }

            const cameraConfig = selectedCameraId
                ? selectedCameraId
                : { facingMode: 'environment' };

            await scanner.start(
                cameraConfig,
                {
                    fps: 10,
                    qrbox: (viewfinderWidth, viewfinderHeight) => {
                        const size = Math.max(
                            140,
                            Math.min(230, Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72)),
                        );
                        return { width: size, height: size };
                    },
                },
                (decodedText) => {
                    const now = Date.now();
                    if (decodedText === lastDecodedPayload && now - lastDecodedAt < 3000) {
                        return;
                    }
                    lastDecodedPayload = decodedText;
                    lastDecodedAt = now;
                    void submitScannedToken(decodedText);
                },
                () => {
                    // Ignore frame-level decode misses.
                },
            );

            cameraActive = true;
        } catch {
            toast.error('Tidak dapat mengakses kamera. Pastikan izin kamera aktif.');
        } finally {
            cameraLoading = false;
        }
    }

    async function stopCamera(): Promise<void> {
        if (!scanner || !cameraActive) return;
        try {
            await scanner.stop();
        } catch {
            // Ignore stop errors if already stopped.
        } finally {
            cameraActive = false;
        }
    }

    async function handleImageFileScan(event: Event): Promise<void> {
        const input = event.currentTarget as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) return;

        try {
            if (!scanner) {
                scanner = new Html5Qrcode(SCANNER_ELEMENT_ID);
            }
            const decodedText = await scanner.scanFile(file, false);
            await submitScannedToken(decodedText);
        } catch {
            toast.error('QR Code tidak terbaca pada gambar tersebut.');
        } finally {
            input.value = '';
        }
    }

    function submitManual(e: SubmitEvent): void {
        e.preventDefault();
        void submitScannedToken(manualToken);
    }

    function applyFilters(): void {
        router.get(
            '/admin/absensi',
            { date: dateFilter, search },
            { preserveState: true, replace: true },
        );
    }

    function submitSearch(e: SubmitEvent): void {
        e.preventDefault();
        applyFilters();
    }

    onMount(() => {
        scanner = new Html5Qrcode(SCANNER_ELEMENT_ID);
    });

    onDestroy(() => {
        if (scanner && cameraActive) {
            void scanner.stop().catch(() => {});
        }
    });
</script>

<AppHead title="Scan Absensi Siswa" />

<div class="flex min-w-0 flex-1 flex-col gap-5 overflow-x-hidden bg-(--bbp-bg) p-4 sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
                Absensi Siswa (Scan QR)
            </h1>
            <p class="text-sm text-(--bbp-muted)">
                Scan pertama otomatis dicatat sebagai <strong>Masuk</strong>, scan kedua di hari yang sama otomatis dicatat sebagai <strong>Pulang</strong>.
            </p>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) px-4 py-2.5">
            <Users class="size-5 text-(--bbp-navy)" aria-hidden="true" />
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-(--bbp-muted)">
                    Hadir Hari Ini
                </p>
                <p class="text-lg font-extrabold text-(--bbp-navy) tabular-nums">
                    {currentTodayCount} siswa
                </p>
            </div>
        </div>
    </div>

    <div class="grid min-w-0 gap-5 lg:grid-cols-12">
        <div class="min-w-0 space-y-4 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:p-5 lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <ScanQrCode class="size-5 text-(--bbp-navy)" aria-hidden="true" />
                    <h2 class="text-base font-bold text-(--bbp-navy)">Scanner Kamera</h2>
                </div>
                {#if cameraActive}
                    <Button type="button" variant="destructive" size="sm" onclick={stopCamera}>
                        <CameraOff class="mr-1.5 size-4" aria-hidden="true" />
                        Hentikan
                    </Button>
                {:else}
                    <Button
                        type="button"
                        size="sm"
                        class="bg-[#0B3D91] text-white hover:bg-[#082E70]"
                        loading={cameraLoading}
                        loadingText="Membuka..."
                        onclick={startCamera}
                    >
                        <Camera class="mr-1.5 size-4" aria-hidden="true" />
                        Mulai Kamera
                    </Button>
                {/if}
            </div>

            {#if cameras.length > 1}
                <div class="grid gap-1.5">
                    <Label for="camera_select">Pilih Kamera</Label>
                    <select
                        id="camera_select"
                        bind:value={selectedCameraId}
                        disabled={cameraActive}
                        class="h-9 w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-3 text-sm text-(--bbp-text)"
                    >
                        {#each cameras as cam (cam.id)}
                            <option value={cam.id}>{cam.label}</option>
                        {/each}
                    </select>
                </div>
            {/if}

            <div class="w-full max-w-full overflow-hidden rounded-xl border border-(--bbp-border) bg-slate-950/90">
                <div id={SCANNER_ELEMENT_ID} class="min-h-56 w-full max-w-full overflow-hidden"></div>
                {#if !cameraActive}
                    <p class="border-t border-(--bbp-border)/40 px-3 py-2 text-center text-xs text-slate-300">
                        Klik <strong>Mulai Kamera</strong> untuk memindai QR Code siswa.
                    </p>
                {/if}
            </div>

            <div class="grid gap-2 border-t border-(--bbp-border) pt-3">
                <Label for="qr_image_upload" class="text-xs">Atau Scan dari Gambar QR</Label>
                <input
                    id="qr_image_upload"
                    type="file"
                    accept="image/*"
                    onchange={handleImageFileScan}
                    class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2.5 py-1.5 text-xs text-(--bbp-text) file:mr-3 file:rounded file:border-0 file:bg-[#0B3D91] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white"
                />
            </div>

            <form onsubmit={submitManual} class="flex gap-2 border-t border-(--bbp-border) pt-3">
                <Input
                    bind:value={manualToken}
                    placeholder="Input manual kode QR (opsional)..."
                    class="bg-(--bbp-bg) text-xs"
                />
                <Button type="submit" variant="outline" size="sm" disabled={scanningSubmit}>
                    Catat
                </Button>
            </form>

            {#if lastResult}
                <div
                    class="rounded-lg border p-3 {lastResult.ok
                        ? 'border-emerald-300 bg-emerald-50/70 dark:border-emerald-800 dark:bg-emerald-950/30'
                        : 'border-rose-300 bg-rose-50/70 dark:border-rose-800 dark:bg-rose-950/30'}"
                >
                    <div class="flex items-start gap-2.5">
                        {#if lastResult.ok}
                            <CheckCircle2 class="mt-0.5 size-5 shrink-0 text-emerald-600" aria-hidden="true" />
                        {:else}
                            <XCircle class="mt-0.5 size-5 shrink-0 text-rose-600" aria-hidden="true" />
                        {/if}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="text-xs font-bold {lastResult.ok ? 'text-emerald-900 dark:text-emerald-200' : 'text-rose-900 dark:text-rose-200'}">
                                    {lastResult.message}
                                </p>
                                {#if lastResult.action}
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {lastResult.action === 'check_in' ? 'bg-emerald-600 text-white' : 'bg-sky-600 text-white'}">
                                        {lastResult.action === 'check_in' ? 'MASUK' : 'PULANG'}
                                    </span>
                                {/if}
                            </div>
                            {#if lastResult.attendance}
                                <div class="mt-2 flex items-center gap-2.5">
                                    {#if lastResult.attendance.photo_url}
                                        <img
                                            src={lastResult.attendance.photo_url}
                                            alt={lastResult.attendance.student_name}
                                            class="size-10 rounded-md border border-(--bbp-border) object-cover"
                                        />
                                    {/if}
                                    <div class="min-w-0 text-xs">
                                        <p class="font-semibold text-(--bbp-text)">
                                            {lastResult.attendance.student_name}
                                        </p>
                                        <p class="text-(--bbp-muted)">
                                            {lastResult.attendance.participant_code ?? '-'} · Masuk: {formatTimeOnly(lastResult.attendance.checked_in_at)} · Pulang: {formatTimeOnly(lastResult.attendance.checked_out_at)}
                                        </p>
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>
                </div>
            {/if}
        </div>

        <div class="min-w-0 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4 sm:p-5 lg:col-span-7">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-(--bbp-navy)">Riwayat Absensi</h2>
                    <p class="text-xs text-(--bbp-muted)">1 baris per siswa per hari (Scan Masuk &amp; Scan Pulang).</p>
                </div>

                <form onsubmit={submitSearch} class="flex flex-wrap items-center gap-2">
                    <Input
                        type="date"
                        bind:value={dateFilter}
                        onchange={applyFilters}
                        class="w-full bg-(--bbp-bg) text-xs sm:w-38"
                    />
                    <div class="relative w-full sm:w-48">
                        <Search class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-(--bbp-muted)" aria-hidden="true" />
                        <Input
                            bind:value={search}
                            placeholder="Cari nama / ID..."
                            class="bg-(--bbp-bg) pl-8 text-xs"
                        />
                    </div>
                </form>
            </div>

            {#if records.length === 0}
                <div class="mt-4 rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-10 text-center text-sm text-(--bbp-muted)">
                    Belum ada data absensi untuk filter saat ini.
                </div>
            {:else}
                <div class="mt-4 overflow-x-auto rounded-lg border border-(--bbp-border)">
                    <table class="w-full min-w-140 text-left text-sm">
                        <thead class="border-b border-(--bbp-border) bg-(--bbp-bg) text-xs font-semibold text-(--bbp-muted)">
                            <tr>
                                <th class="px-3.5 py-2.5">Siswa</th>
                                <th class="px-3.5 py-2.5">Tanggal</th>
                                <th class="px-3.5 py-2.5">Scan Masuk</th>
                                <th class="px-3.5 py-2.5">Scan Pulang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-(--bbp-border)/70">
                            {#each records as item (item.id)}
                                <tr class="hover:bg-(--bbp-bg)/60">
                                    <td class="px-3.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            {#if item.photo_url}
                                                <img
                                                    src={item.photo_url}
                                                    alt={item.student_name}
                                                    class="size-8 shrink-0 rounded-md border border-(--bbp-border) object-cover"
                                                />
                                            {:else}
                                                <div class="flex size-8 shrink-0 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-bg) text-[11px] font-bold text-(--bbp-muted)">
                                                    {item.student_name.slice(0, 2).toUpperCase()}
                                                </div>
                                            {/if}
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold text-(--bbp-text)">
                                                    {item.student_name}
                                                </p>
                                                <p class="font-mono text-[11px] text-(--bbp-muted)">
                                                    {item.participant_code ?? '-'}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-xs text-(--bbp-muted) whitespace-nowrap">
                                        {formatDateOnly(item.attendance_date ?? item.checked_in_at)}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-xs whitespace-nowrap">
                                        {#if item.checked_in_at}
                                            <p class="font-semibold text-emerald-700 dark:text-emerald-300">
                                                {formatTimeOnly(item.checked_in_at)}
                                            </p>
                                            <p class="text-[11px] text-(--bbp-muted)">
                                                {item.scanned_by}
                                            </p>
                                        {:else}
                                            <span class="text-(--bbp-muted)">—</span>
                                        {/if}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-xs whitespace-nowrap">
                                        {#if item.checked_out_at}
                                            <p class="font-semibold text-sky-700 dark:text-sky-300">
                                                {formatTimeOnly(item.checked_out_at)}
                                            </p>
                                            <p class="text-[11px] text-(--bbp-muted)">
                                                {item.checkout_scanned_by ?? 'Admin'}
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

<style>
    :global(#admin-qr-reader),
    :global(#admin-qr-reader > div) {
        max-width: 100% !important;
        width: 100% !important;
    }

    :global(#admin-qr-reader video),
    :global(#admin-qr-reader canvas) {
        max-width: 100% !important;
        width: 100% !important;
        height: auto !important;
        display: block;
    }
</style>
