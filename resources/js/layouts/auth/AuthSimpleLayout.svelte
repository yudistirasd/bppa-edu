<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import type { Snippet } from 'svelte';
    import type { AcademyBrand } from '@/data/landing';
    import { themeState } from '@/lib/theme.svelte';
    import { toUrl } from '@/lib/utils';
    import { home } from '@/routes';

    const brand = $derived(
        (page.props as { brand?: AcademyBrand }).brand,
    );

    let {
        title = '',
        description = '',
        panelTitle = 'Portal Belajar & Pendaftaran',
        panelDescription = 'Akses jadwal gelombang, berkas pendaftaran, dan informasi kelas dalam satu tempat.',
        accentMode = 'participant',
        panelMeta,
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

    const resolvedPanelMeta = $derived(
        panelMeta ?? [
            { label: 'Program', value: brand?.subtitle ?? '' },
            { label: 'Pendampingan', value: brand?.guarantee ?? '' },
        ],
    );

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');

    function toggleTheme(): void {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }
</script>

<div
    class="grid min-h-dvh bg-(--bbp-bg) text-(--bbp-text) antialiased lg:h-dvh lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:overflow-hidden"
>
    <aside
        class="relative hidden flex-col justify-between overflow-hidden bg-[#0B3D91] px-8 py-8 text-white lg:flex xl:px-12 xl:py-10"
    >
        <img
            src="/images/hero-academy.jpg"
            alt=""
            aria-hidden="true"
            class="absolute inset-0 h-full w-full object-cover"
        />
        <div
            class="absolute inset-0 bg-linear-to-t from-[#082E70]/95 via-[#0B3D91]/75 to-[#0B3D91]/55"
            aria-hidden="true"
        ></div>

        <Link
            href={toUrl(home())}
            class="relative z-10 inline-flex w-fit items-center gap-3.5 rounded-lg pr-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B3D91]"
        >
            <img
                src="/logo-transparan.webp"
                alt="Logo {brand?.name ?? ''}"
                class="h-11 w-auto rounded-lg bg-white/95 px-2 py-1 object-contain shadow-sm"
            />
            <span class="leading-tight">
                <span class="block text-base font-bold tracking-tight text-white">
                    {brand?.shortName ?? ''}
                </span>
                <span class="block text-xs text-slate-100">
                    {brand?.subtitle ?? ''}
                </span>
            </span>
        </Link>

        <div class="relative z-10 mt-auto max-w-xl space-y-5 pb-6">
            <div
                class="h-1 w-12 rounded-full {accentMode === 'admin'
                    ? 'bg-[#fbbf24]'
                    : 'bg-white/80'}"
                aria-hidden="true"
            ></div>

            <div class="space-y-2.5">
                <h2
                    class="text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl"
                >
                    {panelTitle}
                </h2>
                <p class="text-base leading-relaxed text-slate-100">
                    {panelDescription}
                </p>
            </div>

            {#if resolvedPanelMeta.length > 0}
                <dl
                    class="grid gap-5 border-t border-white/20 pt-5 sm:grid-cols-2"
                >
                    {#each resolvedPanelMeta as item (item.label)}
                        <div class="space-y-1">
                            <dt class="text-xs font-medium text-slate-200">
                                {item.label}
                            </dt>
                            <dd class="text-sm font-semibold text-white">
                                {item.value}
                            </dd>
                        </div>
                    {/each}
                </dl>
            {/if}
        </div>

        <div
            class="relative z-10 space-y-1 border-t border-white/20 pt-4 text-xs text-slate-200"
        >
            <p class="font-medium text-white">{brand?.name ?? ''}</p>
            <p>{brand?.permitNumber ?? ''}</p>
        </div>
    </aside>

    <div class="relative flex min-h-dvh flex-col lg:h-dvh lg:overflow-y-auto">
        <header
            class="flex shrink-0 items-center justify-between gap-3 border-b border-(--bbp-border) bg-(--bbp-bg) px-5 py-2.5 sm:px-8 lg:pointer-events-none lg:absolute lg:inset-x-0 lg:top-0 lg:z-10 lg:justify-end lg:border-b-0 lg:bg-transparent lg:px-5 lg:py-4"
        >
            <Link
                href={toUrl(home())}
                class="inline-flex min-h-10 items-center gap-2.5 rounded-md pr-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) lg:hidden"
            >
                <img
                    src="/logo-transparan.webp"
                    alt="Logo {brand?.name ?? ''}"
                    class="h-8 w-auto object-contain dark:rounded-md dark:bg-white/95 dark:px-1 dark:py-0.5"
                />
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-(--bbp-navy)">
                        {brand?.shortName ?? ''}
                    </span>
                    <span class="block text-[11px] text-(--bbp-muted)">
                        {brand?.name ?? ''}
                    </span>
                </span>
            </Link>

            <button
                type="button"
                onclick={toggleTheme}
                aria-label={isDark
                    ? 'Aktifkan mode terang'
                    : 'Aktifkan mode gelap'}
                title={isDark ? 'Mode Terang' : 'Mode Gelap'}
                class="pointer-events-auto inline-flex min-h-10 min-w-10 items-center justify-center rounded-md border border-(--bbp-border) bg-(--bbp-surface) px-2 text-(--bbp-text) transition-colors hover:bg-(--accent) hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
            >
                {#if isDark}
                    <Sun class="size-4" aria-hidden="true" />
                    <span class="sr-only">Mode Terang</span>
                {:else}
                    <Moon class="size-4" aria-hidden="true" />
                    <span class="sr-only">Mode Gelap</span>
                {/if}
            </button>
        </header>

        <main
            class="flex flex-1 flex-col items-center justify-center px-5 py-5 sm:px-8 lg:px-8 lg:py-4"
        >
            <div class="w-full max-w-sm space-y-3.5">
                <div class="space-y-1.5 text-center">
                    <div class="hidden items-center justify-center lg:flex">
                        <img
                            src="/logo-transparan.webp"
                            alt="Logo {brand?.name ?? ''}"
                            class="h-10 w-auto object-contain dark:rounded-lg dark:bg-white/95 dark:px-2 dark:py-1"
                        />
                    </div>

                    <h1
                        class="text-xl font-bold tracking-tight text-(--bbp-text) sm:text-2xl"
                    >
                        {title}
                    </h1>
                    <p class="text-xs leading-snug text-(--bbp-muted) sm:text-sm">
                        {description}
                    </p>
                </div>

                {@render children?.()}
            </div>
        </main>

        <footer
            class="shrink-0 border-t border-(--bbp-border) px-5 py-3 text-center text-xs text-(--bbp-muted) lg:hidden"
        >
            {brand?.name ?? ''} · {brand?.permitNumber ?? ''}
        </footer>
    </div>
</div>
