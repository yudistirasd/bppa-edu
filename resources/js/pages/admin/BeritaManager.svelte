<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Berita', href: '/admin/berita' },
        ],
    };
</script>

<script lang="ts">
    import { untrack } from 'svelte';
    import { page, router } from '@inertiajs/svelte';
    import Plus from '@lucide/svelte/icons/plus';
    import Save from '@lucide/svelte/icons/save';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import BlogWysiwygEditor from '@/components/admin/BlogWysiwygEditor.svelte';
    import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.svelte';
    import FileUploadField from '@/components/admin/FileUploadField.svelte';
    import type { BlogContentBlock } from '@/data/landing';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { showErrorToast } from '@/lib/flash-toast';

    interface BeritaRecord {
        id: string;
        slug: string;
        category: 'Pengumuman' | 'Panduan' | 'Kurikulum';
        title: string;
        published_label: string;
        summary: string;
        resolved_cover_url?: string | null;
        content: BlogContentBlock[];
        is_published: boolean;
    }

    let {
        posts,
    }: {
        posts: BeritaRecord[];
    } = $props();

    const errors = $derived((page.props.errors ?? {}) as Record<string, string>);
    let selectedId = $state<string>(untrack(() => posts[0]?.id ?? 'new'));
    let saving = $state(false);
    let confirmOpen = $state(false);
    let deleting = $state(false);
    let coverFiles = $state<File[]>([]);
    let coverError = $state<string | null>(null);

    const COVER_TARGET_RATIO = 16 / 9;
    const COVER_RATIO_TOLERANCE = 0.08;
    const COVER_MIN_WIDTH = 640;

    function getImageDimensions(file: File): Promise<{ width: number; height: number } | null> {
        return new Promise((resolve) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                resolve({ width: img.naturalWidth, height: img.naturalHeight });
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                resolve(null);
            };
            img.src = url;
        });
    }

    async function handleCoverChange(selected: File[]): Promise<void> {
        const file = selected[0] ?? null;
        coverError = null;

        if (!file) {
            form.cover_image = null;
            return;
        }

        const dims = await getImageDimensions(file);
        if (!dims || dims.height === 0) {
            coverError = 'File gambar tidak dapat dibaca. Gunakan JPG, PNG, atau WebP yang valid.';
            form.cover_image = null;
            coverFiles = [];
            return;
        }

        if (dims.width < COVER_MIN_WIDTH) {
            coverError = `Resolusi gambar terlalu kecil (${dims.width}×${dims.height} px). Minimal lebar ${COVER_MIN_WIDTH} px (disarankan 1280×720 px).`;
            form.cover_image = null;
            coverFiles = [];
            return;
        }

        const ratio = dims.width / dims.height;
        if (Math.abs(ratio - COVER_TARGET_RATIO) > COVER_RATIO_TOLERANCE) {
            coverError = `Rasio gambar harus 16:9 landscape (terdeteksi ${dims.width}×${dims.height} px / rasio ${ratio.toFixed(2)}:1). Disarankan 1280×720 px atau 1920×1080 px.`;
            form.cover_image = null;
            coverFiles = [];
            return;
        }

        form.cover_image = file;
    }

    const selectedPost = $derived(posts.find((p) => p.id === selectedId) ?? null);

    function escapeHtml(text: string): string {
        return text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function blocksToHtml(raw: BlogContentBlock[]): string {
        return raw
            .map((item) => {
                if (typeof item === 'string') {
                    return `<p>${escapeHtml(item)}</p>`;
                }
                if (item.type === 'html') {
                    return item.html;
                }
                if (item.type === 'heading') {
                    return `<h2>${escapeHtml(item.text)}</h2>`;
                }
                if (item.type === 'image') {
                    return `<img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.caption ?? '')}" />`;
                }
                if (item.type === 'list') {
                    const lis = item.items.map((li) => `<li>${escapeHtml(li)}</li>`).join('');
                    return `<ul>${lis}</ul>`;
                }
                return `<p>${escapeHtml(item.text ?? '')}</p>`;
            })
            .join('');
    }

    let form = $state({
        title: '',
        category: 'Pengumuman' as BeritaRecord['category'],
        published_label: 'Desember 2026',
        summary: '',
        cover_image: null as File | null,
        html: '',
        is_published: true,
    });

    $effect(() => {
        coverFiles = [];
        coverError = null;
        if (!selectedPost) {
            form = {
                title: '',
                category: 'Pengumuman',
                published_label: 'Desember 2026',
                summary: '',
                cover_image: null,
                html: '',
                is_published: true,
            };
            return;
        }

        form = {
            title: selectedPost.title,
            category: selectedPost.category,
            published_label: selectedPost.published_label,
            summary: selectedPost.summary,
            cover_image: null,
            html: blocksToHtml(selectedPost.content ?? []),
            is_published: selectedPost.is_published,
        };
    });

    function savePost(): void {
        if (coverError) {
            showErrorToast({ cover_image: coverError });
            return;
        }
        saving = true;
        const payload = {
            title: form.title,
            category: form.category,
            published_label: form.published_label,
            summary: form.summary,
            ...(form.cover_image ? { cover_image: form.cover_image } : {}),
            content: [{ type: 'html', html: form.html }],
            is_published: form.is_published,
        };

        if (selectedPost) {
            router.post(
                `/admin/berita/${selectedPost.id}`,
                { ...payload, _method: 'put' },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: () => {
                        form.cover_image = null;
                        coverFiles = [];
                    },
                    onError: (errors) => showErrorToast(errors),
                    onFinish: () => (saving = false),
                },
            );
        } else {
            router.post('/admin/berita', payload, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    form.cover_image = null;
                    coverFiles = [];
                    selectedId = posts[0]?.id ?? 'new';
                },
                onError: (errors) => showErrorToast(errors),
                onFinish: () => (saving = false),
            });
        }
    }

    function deletePost(): void {
        if (!selectedPost) return;
        deleting = true;
        router.delete(`/admin/berita/${selectedPost.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                confirmOpen = false;
                selectedId = posts[0]?.id ?? 'new';
            },
            onError: (errors) => showErrorToast(errors, 'Gagal menghapus berita.'),
            onFinish: () => {
                deleting = false;
            },
        });
    }
</script>

<AppHead title="Kelola Berita" />

<div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Berita</h1>
            <p class="text-sm text-muted-foreground">
                Kelola berita informasi pendaftaran, kurikulum, dan panduan peserta.
            </p>
        </div>
        <Button type="button" variant="outline" onclick={() => (selectedId = 'new')}>
            <Plus class="mr-1.5 size-4" /> Tulis Berita Baru
        </Button>
    </div>

    {#if page.props.flash?.success}
        <div class="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm font-medium text-green-700 dark:text-green-300">
            {page.props.flash.success}
        </div>
    {/if}

    <div class="grid gap-6 lg:grid-cols-12">
        <aside class="space-y-2 lg:col-span-4">
            {#each posts as post (post.id)}
                <button
                    type="button"
                    onclick={() => (selectedId = post.id)}
                    class="flex w-full cursor-pointer flex-col rounded-lg border p-3 text-left transition-colors {selectedId === post.id
                        ? 'border-primary bg-primary/5'
                        : 'border-border bg-card hover:bg-accent/50'}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-primary">{post.category}</span>
                        <span class="text-[11px] text-muted-foreground">
                            {post.is_published ? 'Terbit' : 'Draft'}
                        </span>
                    </div>
                    <p class="mt-1 text-sm font-bold">{post.title}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">{post.published_label}</p>
                </button>
            {/each}
        </aside>

        <div class="rounded-xl border bg-card p-5 lg:col-span-8">
            <div class="space-y-4">
                <div class="grid gap-1.5">
                    <Label>Judul Berita</Label>
                    <Input bind:value={form.title} />
                    <InputError message={errors.title} />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-1.5">
                        <Label>Kategori</Label>
                        <select
                            bind:value={form.category}
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="Pengumuman">Pengumuman</option>
                            <option value="Panduan">Panduan</option>
                            <option value="Kurikulum">Kurikulum</option>
                        </select>
                        <InputError message={errors.category} />
                    </div>
                    <div class="grid gap-1.5">
                        <Label>Label Tanggal</Label>
                        <Input bind:value={form.published_label} placeholder="Desember 2026" />
                        <InputError message={errors.published_label} />
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                            <input type="checkbox" bind:checked={form.is_published} class="size-4" />
                            Terbitkan di Landing
                        </label>
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label>Ringkasan</Label>
                    <textarea
                        bind:value={form.summary}
                        rows="2"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    ></textarea>
                    <InputError message={errors.summary} />
                </div>

                <div class="space-y-2">
                    <FileUploadField
                        label="Cover Berita (rasio 16:9, disarankan 1280×720 px)"
                        hint="JPG, PNG, atau WebP · Maks. 1 MB · Rasio 16:9 landscape · Otomatis dikompres ke WebP"
                        accept=".jpg,.jpeg,.png,.webp"
                        maxSizeMb={1}
                        previewAspectClass="aspect-video"
                        existingUrl={selectedPost?.resolved_cover_url ?? null}
                        error={coverError ?? errors.cover_image}
                        bind:files={coverFiles}
                        onchange={handleCoverChange}
                    />
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        Panduan: gunakan gambar landscape rasio <strong>16:9</strong> (contoh
                        <strong>1280×720 px</strong> atau <strong>1920×1080 px</strong>), lebar minimal
                        <strong>640 px</strong>, agar tampil proporsional di kartu berita dan pratinjau share.
                        Jika dikosongkan, kartu berita otomatis memakai logo BBP Academy.
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label>Isi Berita</Label>
                    <BlogWysiwygEditor bind:value={form.html} />
                    <InputError message={errors.content ?? errors['content.0']} />
                </div>

                <div class="flex items-center justify-between border-t pt-4">
                    {#if selectedPost}
                        <Button type="button" variant="destructive" size="sm" onclick={() => (confirmOpen = true)}>
                            <Trash2 class="mr-1.5 size-4" /> Hapus Berita
                        </Button>
                    {:else}
                        <div></div>
                    {/if}
                    <Button type="button" onclick={savePost} disabled={saving}>
                        <Save class="mr-1.5 size-4" />
                        {selectedPost ? 'Simpan Berita' : 'Terbitkan Berita'}
                    </Button>
                </div>
            </div>
        </div>
    </div>
</div>

<ConfirmDeleteDialog
    bind:open={confirmOpen}
    title="Hapus Berita Ini?"
    description={selectedPost ? `Berita "${selectedPost.title}" akan disembunyikan (soft delete). File media tidak ikut terhapus — hapus manual melalui Settings → Disk Usage.` : 'Berita akan disembunyikan (soft delete). File media harus dihapus manual melalui Settings → Disk Usage.'}
    loading={deleting}
    onConfirm={deletePost}
/>
