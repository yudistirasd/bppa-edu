<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        title = '',
        rawTitle = '',
        children,
    }: {
        title?: string;
        rawTitle?: string;
        children?: Snippet;
    } = $props();

    const appName = 'Berkah Bina Prestasi Academy';
    const fullTitle = $derived(rawTitle || (title ? `${title} - ${appName}` : appName));
</script>

<svelte:head>
    <title>{fullTitle}</title>
    {@render children?.()}
</svelte:head>
