<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Pengguna', href: '/admin/users' },
        ],
    };
</script>

<script lang="ts">
    import { onDestroy, untrack } from 'svelte';
    import { router, useForm } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import Download from '@lucide/svelte/icons/download';
    import ImageUp from '@lucide/svelte/icons/image-up';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Search from '@lucide/svelte/icons/search';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
    import Wallet from '@lucide/svelte/icons/wallet';
    import AppHead from '@/components/AppHead.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        downloadParticipantPhotosBulk,
        formatDateTime,
        formatRupiah,
        getStatusMeta,
        registrationStatusMeta,
    } from '@/lib/registration';

    interface UserClassSummary {
        course_class_id: string;
        class_name: string;
        has_paid: boolean;
        scheme_label: string;
        latest_status: string;
        paid_amount: number;
    }

    interface UserRecord {
        id: string;
        name: string;
        email: string;
        role: string;
        is_dummy: boolean;
        can_edit: boolean;
        can_delete: boolean;
        participant_code: string | null;
        phone: string | null;
        photo_url: string | null;
        profile_complete: boolean;
        registrations_count: number;
        paid_count: number;
        paid_total: number;
        classes: UserClassSummary[];
        created_at: string | null;
    }

    let {
        users = [],
        counts,
        totalPaidAll = 0,
        filters,
    }: {
        users?: UserRecord[];
        counts: { all: number; peserta: number; admin: number };
        totalPaidAll?: number;
        filters: { role: string; search: string };
    } = $props();

    let search = $state(untrack(() => filters.search));
    let editOpen = $state(false);
    let editingUser = $state<UserRecord | null>(null);
    let confirmOpen = $state(false);
    let deleting = $state(false);
    let pendingDelete = $state<UserRecord | null>(null);
    let photoOpen = $state(false);
    let photoTargetUser = $state<UserRecord | null>(null);
    let photoPreviewUrl = $state<string | null>(null);
    let selectedUserIds = $state<string[]>([]);

    const MAX_BULK_PHOTOS = 50;
    const usersWithPhotos = $derived(users.filter((u) => Boolean(u.photo_url)));
    const allPhotosSelected = $derived(
        usersWithPhotos.length > 0 &&
            usersWithPhotos.slice(0, MAX_BULK_PHOTOS).every((u) => selectedUserIds.includes(u.id)),
    );

    function toggleUserSelection(id: string): void {
        if (selectedUserIds.includes(id)) {
            selectedUserIds = selectedUserIds.filter((item) => item !== id);
        } else {
            if (selectedUserIds.length >= MAX_BULK_PHOTOS) {
                toast.warning(`Maksimal ${MAX_BULK_PHOTOS} foto dapat dipilih sekaligus.`);
                return;
            }
            selectedUserIds = [...selectedUserIds, id];
        }
    }

    function toggleAllPhotos(): void {
        if (allPhotosSelected) {
            selectedUserIds = [];
        } else {
            if (usersWithPhotos.length > MAX_BULK_PHOTOS) {
                toast.info(`Memilih ${MAX_BULK_PHOTOS} foto pertama (batas maksimal per unduhan).`);
            }
            selectedUserIds = usersWithPhotos.slice(0, MAX_BULK_PHOTOS).map((u) => u.id);
        }
    }

    function handleBulkPhotoDownload(): void {
        const targets =
            selectedUserIds.length > 0
                ? selectedUserIds
                : usersWithPhotos.slice(0, MAX_BULK_PHOTOS).map((u) => u.id);

        if (selectedUserIds.length === 0 && usersWithPhotos.length > MAX_BULK_PHOTOS) {
            toast.info(`Mengunduh ${MAX_BULK_PHOTOS} foto pertama (batas maksimal per unduhan).`);
        }

        downloadParticipantPhotosBulk(targets);
    }

    const editForm = useForm({
        name: '',
        email: '',
        password: '',
    });

    const photoForm = useForm({
        photo: null as File | null,
    });

    function clearPhotoPreview(): void {
        if (photoPreviewUrl) {
            URL.revokeObjectURL(photoPreviewUrl);
            photoPreviewUrl = null;
        }
    }

    function openPhotoDialog(user: UserRecord): void {
        clearPhotoPreview();
        photoTargetUser = user;
        photoForm.reset();
        photoForm.clearErrors();
        photoOpen = true;
    }

    function handleAdminPhotoChange(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        const file = input.files?.[0] ?? null;
        clearPhotoPreview();
        photoForm.photo = file;
        if (file) {
            photoPreviewUrl = URL.createObjectURL(file);
        }
    }

    function submitPhoto(e: SubmitEvent): void {
        e.preventDefault();
        if (!photoTargetUser) return;
        photoForm.post(`/admin/users/${photoTargetUser.id}/photo`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearPhotoPreview();
                photoOpen = false;
                photoTargetUser = null;
            },
        });
    }

    onDestroy(() => {
        clearPhotoPreview();
    });

    function openEdit(user: UserRecord) {
        editingUser = user;
        editForm.reset();
        editForm.clearErrors();
        editForm.name = user.name;
        editForm.email = user.email;
        editForm.password = '';
        editOpen = true;
    }

    function submitEdit(e: SubmitEvent) {
        e.preventDefault();
        if (!editingUser) return;
        editForm.put(`/admin/users/${editingUser.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen = false;
                editingUser = null;
            },
        });
    }

    function requestDelete(user: UserRecord) {
        pendingDelete = user;
        confirmOpen = true;
    }

    function confirmDelete() {
        if (!pendingDelete) return;
        deleting = true;
        router.delete(`/admin/users/${pendingDelete.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                confirmOpen = false;
                pendingDelete = null;
            },
            onFinish: () => {
                deleting = false;
            },
        });
    }

    const tabs = $derived([
        { key: 'all', label: 'Semua', count: counts.all ?? 0 },
        { key: 'peserta', label: 'Peserta', count: counts.peserta ?? 0 },
        { key: 'admin', label: 'Admin', count: counts.admin ?? 0 },
    ]);

    function applyFilters(next: { role?: string; search?: string }) {
        router.get(
            '/admin/users',
            {
                role: next.role ?? filters.role,
                search: next.search ?? search,
            },
            { preserveState: true, replace: true },
        );
    }

    function submitSearch(e: SubmitEvent) {
        e.preventDefault();
        applyFilters({ search });
    }
</script>

<AppHead title="Daftar Pengguna" />

<div class="flex flex-1 flex-col gap-5 bg-(--bbp-bg) p-4 sm:p-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-(--bbp-navy)">
            Daftar Pengguna
        </h1>
        <p class="text-sm text-(--bbp-muted)">
            Data seluruh akun peserta dan admin, termasuk kelas yang diambil serta total pembayaran lunas.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-(--bbp-muted)">
                    Total Pengguna
                </p>
                <Users class="size-4 text-(--bbp-navy)" aria-hidden="true" />
            </div>
            <p class="mt-2 text-2xl font-extrabold text-(--bbp-text) tabular-nums">
                {counts.all}
            </p>
            <p class="mt-1 text-xs text-(--bbp-muted)">
                {counts.peserta} peserta · {counts.admin} admin
            </p>
        </div>

        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-(--bbp-muted)">
                    Admin Aktif
                </p>
                <ShieldCheck class="size-4 text-(--bbp-navy)" aria-hidden="true" />
            </div>
            <p class="mt-2 text-2xl font-extrabold text-(--bbp-text) tabular-nums">
                {counts.admin}
            </p>
            <p class="mt-1 text-xs text-(--bbp-muted)">
                Pengelola portal &amp; konten
            </p>
        </div>

        <div class="rounded-xl border border-emerald-300 bg-emerald-50/60 p-4 dark:border-emerald-800 dark:bg-emerald-950/25">
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">
                    Total Lunas (Hasil Filter)
                </p>
                <Wallet class="size-4 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
            </div>
            <p class="mt-2 text-2xl font-extrabold text-emerald-900 tabular-nums dark:text-emerald-200">
                {formatRupiah(totalPaidAll)}
            </p>
            <p class="mt-1 text-xs text-emerald-800/80 dark:text-emerald-300/80">
                Akumulasi pembayaran lunas peserta tampil
            </p>
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            {#each tabs as tab (tab.key)}
                <button
                    type="button"
                    onclick={() => applyFilters({ role: tab.key })}
                    class="inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-xs font-semibold transition-colors {filters.role === tab.key
                        ? 'border-[#0B3D91] bg-[#0B3D91] text-white'
                        : 'border-(--bbp-border) bg-(--bbp-surface) text-(--bbp-text) hover:border-(--bbp-blue)'}"
                >
                    {tab.label}
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px]">
                        {tab.count}
                    </span>
                </button>
            {/each}
        </div>

        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            {#if usersWithPhotos.length > 0}
                <Button
                    type="button"
                    variant="outline"
                    class="h-9 shrink-0 gap-1.5 border-(--bbp-border) bg-(--bbp-surface) text-xs font-semibold text-(--bbp-navy) hover:border-(--bbp-blue)"
                    onclick={handleBulkPhotoDownload}
                >
                    <Download class="size-3.5" aria-hidden="true" />
                    {#if selectedUserIds.length > 0}
                        Unduh Foto ({selectedUserIds.length} terpilih)
                    {:else}
                        Unduh Foto (Maks. {Math.min(usersWithPhotos.length, MAX_BULK_PHOTOS)})
                    {/if}
                </Button>
            {/if}
            <form onsubmit={submitSearch} class="relative w-full sm:w-72">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-(--bbp-muted)" aria-hidden="true" />
                <Input
                    bind:value={search}
                    placeholder="Cari nama, email, atau kode peserta..."
                    class="bg-(--bbp-surface) pl-9"
                />
            </form>
        </div>
    </div>

    {#if users.length === 0}
        <div class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-10 text-center text-sm text-(--bbp-muted)">
            Tidak ada pengguna sesuai filter saat ini.
        </div>
    {:else}
        <div class="overflow-x-auto rounded-xl border border-(--bbp-border) bg-(--bbp-surface)">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-(--bbp-border) bg-(--bbp-bg) text-xs font-semibold text-(--bbp-muted)">
                    <tr>
                        <th class="w-10 px-3 py-3 text-center">
                            <input
                                type="checkbox"
                                checked={allPhotosSelected}
                                disabled={usersWithPhotos.length === 0}
                                onchange={toggleAllPhotos}
                                aria-label="Pilih semua pengguna yang memiliki foto"
                                class="size-4 rounded border-(--bbp-border) accent-[#0B3D91]"
                            />
                        </th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Kelas yang Diambil</th>
                        <th class="px-4 py-3 text-right">Total Lunas</th>
                        <th class="px-4 py-3">Terdaftar</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-(--bbp-border)/70">
                    {#each users as user (user.id)}
                        <tr class="align-top hover:bg-(--bbp-bg)/60">
                            <td class="px-3 py-3 text-center">
                                {#if user.photo_url}
                                    <input
                                        type="checkbox"
                                        checked={selectedUserIds.includes(user.id)}
                                        onchange={() => toggleUserSelection(user.id)}
                                        aria-label={`Pilih foto ${user.name}`}
                                        class="mt-1 size-4 rounded border-(--bbp-border) accent-[#0B3D91]"
                                    />
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-3">
                                    {#if user.photo_url}
                                        <img
                                            src={user.photo_url}
                                            alt={`Foto ${user.name}`}
                                            class="size-10 shrink-0 rounded-md border border-(--bbp-border) object-cover"
                                        />
                                    {:else}
                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-bg) text-xs font-bold text-(--bbp-muted)">
                                            {user.name.slice(0, 2).toUpperCase()}
                                        </div>
                                    {/if}
                                    <div class="min-w-0">
                                        <p class="font-semibold text-(--bbp-text)">{user.name}</p>
                                        <p class="text-xs text-(--bbp-muted)">{user.email}</p>
                                        {#if user.participant_code || user.phone}
                                            <p class="mt-0.5 font-mono text-[11px] text-(--bbp-muted)">
                                                {#if user.participant_code}ID: {user.participant_code}{/if}
                                                {#if user.participant_code && user.phone} · {/if}
                                                {#if user.phone}{user.phone}{/if}
                                            </p>
                                        {/if}
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                {#if user.role === 'admin'}
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#0B3D91]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#0B3D91] dark:bg-sky-400/15 dark:text-sky-300">
                                        <ShieldCheck class="size-3" aria-hidden="true" />
                                        Admin
                                    </span>
                                {:else}
                                    <span class="inline-flex items-center rounded-full bg-slate-200/70 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                        Peserta
                                    </span>
                                    {#if !user.profile_complete}
                                        <p class="mt-1 text-[10px] font-medium text-amber-700 dark:text-amber-300">
                                            Profil belum lengkap
                                        </p>
                                    {/if}
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                {#if user.role !== 'peserta'}
                                    <span class="text-xs text-(--bbp-muted)">—</span>
                                {:else if user.classes.length === 0}
                                    <span class="text-xs text-(--bbp-muted)">Belum mengambil kelas</span>
                                {:else}
                                    <div class="flex flex-wrap gap-1.5">
                                        {#each user.classes as cls (cls.course_class_id)}
                                            {@const meta = getStatusMeta(registrationStatusMeta, cls.latest_status)}
                                            <span class="inline-flex items-center gap-1 rounded-md border border-(--bbp-border) bg-(--bbp-bg) px-2 py-1 text-[11px]">
                                                <span class="font-semibold text-(--bbp-text)">{cls.class_name}</span>
                                                <span class="text-(--bbp-muted)">· {cls.scheme_label}</span>
                                                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold {meta.className}">
                                                    {meta.label}
                                                </span>
                                            </span>
                                        {/each}
                                    </div>
                                {/if}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {#if user.role !== 'peserta'}
                                    <span class="text-xs text-(--bbp-muted)">—</span>
                                {:else}
                                    <p class="font-bold text-(--bbp-navy) tabular-nums">
                                        {formatRupiah(user.paid_total)}
                                    </p>
                                    <p class="text-[11px] text-(--bbp-muted)">
                                        {user.paid_count} transaksi lunas
                                    </p>
                                {/if}
                            </td>
                            <td class="px-4 py-3 text-xs text-(--bbp-muted) whitespace-nowrap">
                                {formatDateTime(user.created_at)}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Ubah foto ${user.name}`}
                                        title={`Ubah foto ${user.name}`}
                                        onclick={() => openPhotoDialog(user)}
                                    >
                                        <ImageUp class="size-4" aria-hidden="true" />
                                    </Button>
                                    {#if user.photo_url}
                                        <a
                                            href={`${user.photo_url}${user.photo_url.includes('?') ? '&' : '?'}download=1`}
                                            aria-label={`Unduh foto ${user.name}`}
                                            title={`Unduh foto ${user.name}`}
                                            class="inline-flex size-8 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-blue) hover:border-(--bbp-blue) hover:bg-(--bbp-blue)/10"
                                        >
                                            <Download class="size-4" aria-hidden="true" />
                                        </a>
                                    {/if}
                                    {#if user.can_edit}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label={user.role === 'admin'
                                                ? `Ubah password ${user.name}`
                                                : `Ubah ${user.name}`}
                                            onclick={() => openEdit(user)}
                                        >
                                            <Pencil class="size-4" aria-hidden="true" />
                                        </Button>
                                    {/if}
                                    {#if user.can_delete}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Hapus ${user.name}`}
                                            onclick={() => requestDelete(user)}
                                        >
                                            <Trash2 class="size-4 text-destructive" aria-hidden="true" />
                                        </Button>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</div>

<Dialog bind:open={editOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogTitle>
            {editingUser?.role === 'admin' ? 'Ubah Password Admin' : 'Ubah Akun Dummy'}
        </DialogTitle>
        <DialogDescription>
            {#if editingUser?.role === 'admin'}
                Masukkan password baru untuk akun admin <strong>{editingUser.email}</strong>.
            {:else}
                Hanya akun peserta dummy (<code>dummy.*@bbpedu.com</code>) yang dapat diubah dari menu ini.
            {/if}
        </DialogDescription>

        <form onsubmit={submitEdit} class="space-y-4 pt-2">
            {#if editingUser?.role !== 'admin'}
                <div class="grid gap-1.5">
                    <Label for="dummy_name">Nama</Label>
                    <Input id="dummy_name" bind:value={editForm.name} required />
                    <InputError message={editForm.errors.name} />
                </div>
                <div class="grid gap-1.5">
                    <Label for="dummy_email">Email</Label>
                    <Input id="dummy_email" type="email" bind:value={editForm.email} required />
                    <InputError message={editForm.errors.email} />
                </div>
            {/if}
            <div class="grid gap-1.5">
                <Label for="dummy_password">
                    {editingUser?.role === 'admin' ? 'Password Baru' : 'Password Baru (opsional)'}
                </Label>
                <Input
                    id="dummy_password"
                    type="password"
                    bind:value={editForm.password}
                    required={editingUser?.role === 'admin'}
                    placeholder={editingUser?.role === 'admin'
                        ? 'Minimal 6 karakter'
                        : 'Kosongkan jika tidak diubah'}
                />
                <InputError message={editForm.errors.password} />
            </div>

            <DialogFooter class="gap-2">
                <Button type="button" variant="outline" onclick={() => (editOpen = false)}>
                    Batal
                </Button>
                <Button type="submit" loading={editForm.processing} loadingText="Menyimpan...">
                    Simpan Perubahan
                </Button>
            </DialogFooter>
        </form>
    </DialogContent>
</Dialog>

<Dialog
    bind:open={photoOpen}
    onOpenChange={(open) => {
        if (!open) {
            clearPhotoPreview();
        }
    }}
>
    <DialogContent class="sm:max-w-md">
        <DialogTitle>Ubah Foto Profil Pengguna</DialogTitle>
        <DialogDescription>
            Unggah ulang pas foto untuk <strong>{photoTargetUser?.name ?? '-'}</strong>.
        </DialogDescription>

        <form onsubmit={submitPhoto} class="space-y-4 pt-2">
            <div class="flex items-center gap-4">
                <div class="flex aspect-3/4 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-(--bbp-border) bg-(--bbp-bg)">
                    {#if photoPreviewUrl ?? photoTargetUser?.photo_url}
                        <img
                            src={photoPreviewUrl ?? photoTargetUser?.photo_url ?? ''}
                            alt={`Preview foto ${photoTargetUser?.name ?? ''}`}
                            class="h-full w-full object-cover"
                        />
                    {:else}
                        <span class="px-1 text-center text-[10px] font-medium text-(--bbp-muted)">
                            Belum ada foto
                        </span>
                    {/if}
                </div>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <Label for="admin_user_photo">Pilih Foto Baru</Label>
                    <input
                        id="admin_user_photo"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                        onchange={handleAdminPhotoChange}
                        class="w-full rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-2.5 py-1.5 text-xs text-(--bbp-text) file:mr-3 file:rounded file:border-0 file:bg-[#0B3D91] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white"
                    />
                    <p class="text-[11px] text-(--bbp-muted)">
                        Format JPG, PNG, atau WEBP (maks. 5 MB).
                    </p>
                    <InputError message={photoForm.errors.photo} />
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button type="button" variant="outline" onclick={() => (photoOpen = false)}>
                    Batal
                </Button>
                <Button type="submit" loading={photoForm.processing} loadingText="Mengunggah...">
                    Simpan Foto
                </Button>
            </DialogFooter>
        </form>
    </DialogContent>
</Dialog>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title="Hapus Akun Dummy"
    description={pendingDelete
        ? `Akun dummy ${pendingDelete.name} (${pendingDelete.email}) beserta data pendaftarannya akan dihapus.`
        : 'Akun dummy ini akan dihapus.'}
    loading={deleting}
    onConfirm={confirmDelete}
/>
