<script lang="ts">
    import { page } from '@inertiajs/svelte';

    const portalLabel = $derived(
        page.props.auth?.user?.role === 'admin'
            ? 'Portal Admin'
            : 'Portal Peserta',
    );
</script>

<div
    class="flex h-8 w-10 shrink-0 items-center justify-center overflow-hidden rounded-md bg-white p-0.5 shadow-sm group-data-[collapsible=icon]:size-8"
>
    <img
        src="/logo-transparan.webp"
        alt="Logo Berkah Bina Prestasi"
        class="h-full w-full object-contain"
    />
</div>
<div
    class="ml-1 grid flex-1 text-left text-sm leading-tight group-data-[collapsible=icon]:hidden"
>
    <span class="truncate font-bold tracking-tight text-white">
        BBP Academy
    </span>
    <span class="truncate text-xs font-medium text-amber-300">
        {portalLabel}
    </span>
</div>
