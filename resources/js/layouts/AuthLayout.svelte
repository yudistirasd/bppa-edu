<script lang="ts">
    import type { Snippet } from 'svelte';
    import AuthLayout from '@/layouts/auth/AuthSimpleLayout.svelte';

    let {
        title = '',
        description = '',
        panelTitle = undefined,
        panelDescription = undefined,
        accentMode = undefined,
        panelMeta = undefined,
        children,
    }: {
        title?: string;
        description?: string;
        panelTitle?: string;
        panelDescription?: string;
        accentMode?: 'participant' | 'admin';
        panelMeta?: { label: string; value: string }[];
        children?: Snippet;
    } = $props();
</script>

<AuthLayout
    {title}
    {description}
    {panelTitle}
    {panelDescription}
    {accentMode}
    {panelMeta}
>
    {@render children?.()}
</AuthLayout>
