<script lang="ts">
    import { onDestroy, onMount } from 'svelte';
    import { Editor } from '@tiptap/core';
    import Image from '@tiptap/extension-image';
    import Link from '@tiptap/extension-link';
    import Placeholder from '@tiptap/extension-placeholder';
    import StarterKit from '@tiptap/starter-kit';
    import Bold from '@lucide/svelte/icons/bold';
    import Heading2 from '@lucide/svelte/icons/heading-2';
    import Heading3 from '@lucide/svelte/icons/heading-3';
    import ImagePlus from '@lucide/svelte/icons/image-plus';
    import Italic from '@lucide/svelte/icons/italic';
    import Link2 from '@lucide/svelte/icons/link-2';
    import List from '@lucide/svelte/icons/list';
    import ListOrdered from '@lucide/svelte/icons/list-ordered';
    import Quote from '@lucide/svelte/icons/quote';
    import Redo2 from '@lucide/svelte/icons/redo-2';
    import Strikethrough from '@lucide/svelte/icons/strikethrough';
    import Undo2 from '@lucide/svelte/icons/undo-2';
    import { toast } from 'svelte-sonner';

    let {
        value = $bindable(''),
        placeholder = 'Tulis isi artikel di sini...',
    }: {
        value?: string;
        placeholder?: string;
    } = $props();

    let element: HTMLDivElement | undefined = $state();
    let editor: Editor | undefined = $state();
    let uploading = $state(false);
    let tick = $state(0);

    onMount(() => {
        if (!element) return;

        editor = new Editor({
            element,
            extensions: [
                StarterKit.configure({
                    heading: { levels: [2, 3] },
                }),
                Image.configure({
                    HTMLAttributes: {
                        class: 'my-4 max-h-[420px] w-auto rounded-lg border object-cover',
                    },
                }),
                Link.configure({
                    openOnClick: false,
                    HTMLAttributes: {
                        class: 'text-primary underline underline-offset-2',
                    },
                }),
                Placeholder.configure({
                    placeholder,
                }),
            ],
            content: value,
            editorProps: {
                attributes: {
                    class: 'tiptap-editor min-h-[300px] px-4 py-3 text-sm leading-relaxed focus:outline-none',
                },
            },
            onTransaction: () => {
                tick += 1;
            },
            onUpdate: ({ editor: ed }) => {
                value = ed.getHTML();
            },
        });
    });

    onDestroy(() => {
        editor?.destroy();
    });

    $effect(() => {
        if (!editor) return;
        const current = editor.getHTML();
        if (value !== current) {
            editor.commands.setContent(value || '', { emitUpdate: false });
        }
    });

    function isActive(name: string, attrs?: Record<string, unknown>): boolean {
        void tick;
        return editor?.isActive(name, attrs) ?? false;
    }

    function setLink(): void {
        if (!editor) return;
        const previousUrl = editor.getAttributes('link').href as string | undefined;
        const url = window.prompt('Masukkan URL tautan:', previousUrl ?? 'https://');
        if (url === null) return;

        if (url.trim() === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }

        editor.chain().focus().extendMarkRange('link').setLink({ href: url.trim() }).run();
    }

    async function handleImageUpload(event: Event): Promise<void> {
        const input = event.target as HTMLInputElement;
        const file = input.files?.[0];
        if (!file || !editor) return;

        uploading = true;
        const formData = new FormData();
        formData.append('image', file);

        const xsrfCookie = document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];
        const csrfMeta =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        const headers: Record<string, string> = {
            Accept: 'application/json',
        };
        if (xsrfCookie) {
            headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
        } else if (csrfMeta) {
            headers['X-CSRF-TOKEN'] = csrfMeta;
        }

        try {
            const response = await fetch('/admin/landing/media', {
                method: 'POST',
                credentials: 'same-origin',
                headers,
                body: formData,
            });

            if (response.ok) {
                const data = (await response.json()) as { url: string };
                editor.chain().focus().setImage({ src: data.url }).run();
                toast.success('Gambar berhasil disisipkan.');
            } else {
                toast.error('Gagal mengunggah gambar.');
            }
        } catch {
            toast.error('Terjadi kesalahan saat mengunggah gambar.');
        } finally {
            uploading = false;
            input.value = '';
        }
    }
</script>

<div class="overflow-hidden rounded-md border bg-background">
    <div class="flex flex-wrap items-center gap-1 border-b bg-muted/40 p-1.5">
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleBold().run()}
            title="Tebal (Bold)"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('bold')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Bold class="size-4" />
        </button>
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleItalic().run()}
            title="Miring (Italic)"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('italic')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Italic class="size-4" />
        </button>
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleStrike().run()}
            title="Coret (Strikethrough)"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('strike')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Strikethrough class="size-4" />
        </button>

        <div class="mx-1 h-5 w-px bg-border"></div>

        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleHeading({ level: 2 }).run()}
            title="Heading 2"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('heading', { level: 2 })
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Heading2 class="size-4" />
        </button>
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleHeading({ level: 3 }).run()}
            title="Heading 3"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('heading', { level: 3 })
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Heading3 class="size-4" />
        </button>

        <div class="mx-1 h-5 w-px bg-border"></div>

        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleBulletList().run()}
            title="Daftar Bullet"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('bulletList')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <List class="size-4" />
        </button>
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleOrderedList().run()}
            title="Daftar Bernomor"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('orderedList')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <ListOrdered class="size-4" />
        </button>
        <button
            type="button"
            onclick={() => editor?.chain().focus().toggleBlockquote().run()}
            title="Kutipan"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('blockquote')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Quote class="size-4" />
        </button>

        <div class="mx-1 h-5 w-px bg-border"></div>

        <button
            type="button"
            onclick={setLink}
            title="Sisipkan Tautan"
            class="inline-flex size-8 items-center justify-center rounded text-xs font-medium transition-colors {isActive('link')
                ? 'bg-primary text-primary-foreground'
                : 'hover:bg-accent'}"
        >
            <Link2 class="size-4" />
        </button>

        <label
            title="Upload & Sisipkan Gambar"
            class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded px-2.5 text-xs font-medium transition-colors hover:bg-accent"
        >
            <ImagePlus class="size-4" />
            <span>{uploading ? 'Mengunggah...' : 'Gambar'}</span>
            <input
                type="file"
                accept="image/*"
                class="hidden"
                disabled={uploading}
                onchange={handleImageUpload}
            />
        </label>

        <div class="ml-auto flex items-center gap-1">
            <button
                type="button"
                onclick={() => editor?.chain().focus().undo().run()}
                title="Undo"
                class="inline-flex size-8 items-center justify-center rounded text-xs hover:bg-accent"
            >
                <Undo2 class="size-4" />
            </button>
            <button
                type="button"
                onclick={() => editor?.chain().focus().redo().run()}
                title="Redo"
                class="inline-flex size-8 items-center justify-center rounded text-xs hover:bg-accent"
            >
                <Redo2 class="size-4" />
            </button>
        </div>
    </div>

    <div bind:this={element}></div>
</div>

<style>
    :global(.tiptap-editor p.is-editor-empty:first-child::before) {
        content: attr(data-placeholder);
        float: left;
        height: 0;
        pointer-events: none;
        color: var(--muted-foreground);
    }

    :global(.tiptap-editor h2) {
        margin-top: 1.25rem;
        margin-bottom: 0.5rem;
        font-size: 1.25rem;
        font-weight: 700;
    }

    :global(.tiptap-editor h3) {
        margin-top: 1rem;
        margin-bottom: 0.375rem;
        font-size: 1.075rem;
        font-weight: 700;
    }

    :global(.tiptap-editor p) {
        margin-bottom: 0.75rem;
    }

    :global(.tiptap-editor ul) {
        margin-bottom: 0.75rem;
        list-style-type: disc;
        padding-left: 1.5rem;
    }

    :global(.tiptap-editor ol) {
        margin-bottom: 0.75rem;
        list-style-type: decimal;
        padding-left: 1.5rem;
    }

    :global(.tiptap-editor blockquote) {
        margin-bottom: 0.75rem;
        border-left: 3px solid var(--border);
        padding-left: 0.875rem;
        color: var(--muted-foreground);
        font-style: italic;
    }
</style>
