<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Menu from '@lucide/svelte/icons/menu';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import {
        Sheet,
        SheetContent,
        SheetHeader,
        SheetTitle,
        SheetTrigger,
    } from '@/components/ui/sheet';
    import {
        academyBrand as defaultBrand,
        navItems,
        type AcademyBrand,
    } from '@/data/landing';
    import { themeState } from '@/lib/theme.svelte';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    let {
        isAuthenticated = false,
        brand = defaultBrand,
    }: {
        isAuthenticated?: boolean;
        brand?: AcademyBrand;
    } = $props();

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');

    let mobileOpen = $state(false);

    function isActiveRoute(href: string): boolean {
        const current = page.url.split('?')[0].split('#')[0];
        if (href === '/') {
            return current === '/';
        }
        return current === href || current.startsWith(`${href}/`);
    }

    function toggleTheme(): void {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }

    function handleMobileNavClick(): void {
        mobileOpen = false;
    }
</script>

<header
    class="border-b border-[#082E70] bg-[#0B3D91] text-white shadow-sm"
>
    <div
        class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8"
    >
        <Link
            href="/"
            class="flex min-h-11 items-center gap-3 rounded-md pr-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
        >
            <img
                src="/logo-sm.webp"
                alt="Logo Berkah Bina Prestasi Academy"
                width="66"
                height="40"
                class="h-10 w-auto rounded bg-white p-0.5 object-contain"
            />
            <div class="leading-tight">
                <span
                    class="block text-sm font-bold tracking-tight text-white sm:text-base"
                >
                    {brand.shortName} - {brand.name}
                </span>
                <span class="hidden text-xs text-slate-200 sm:block">
                    {brand.subtitle}
                </span>
            </div>
        </Link>

        <nav
            aria-label="Navigasi utama"
            class="hidden items-center gap-1 lg:flex"
        >
            {#each navItems as item (item.href)}
                {@const active = isActiveRoute(item.href)}
                <Link
                    href={item.href}
                    aria-current={active ? 'page' : undefined}
                    class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white {active
                        ? 'bg-white/20 font-semibold text-white'
                        : 'text-white/90 hover:bg-white/15 hover:text-white'}"
                >
                    {item.label}
                </Link>
            {/each}
        </nav>

        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick={toggleTheme}
                aria-label={isDark
                    ? 'Aktifkan mode terang'
                    : 'Aktifkan mode gelap'}
                title={isDark ? 'Mode Terang' : 'Mode Gelap'}
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-white/25 bg-white/10 px-2.5 text-sm font-medium text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
            >
                {#if isDark}
                    <Sun class="size-4" aria-hidden="true" />
                    <span class="sr-only">Mode Terang</span>
                {:else}
                    <Moon class="size-4" aria-hidden="true" />
                    <span class="sr-only">Mode Gelap</span>
                {/if}
            </button>

            <Link
                href={toUrl(isAuthenticated ? dashboard() : login())}
                class="hidden min-h-11 items-center justify-center rounded-md bg-white px-4 text-sm font-bold text-[#0B3D91] transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B3D91] sm:inline-flex"
            >
                {isAuthenticated ? 'Dashboard' : 'Masuk / Daftar'}
            </Link>

            <div class="lg:hidden">
                <Sheet bind:open={mobileOpen}>
                    <SheetTrigger asChild>
                        {#snippet children(props)}
                            <button
                                {...props}
                                type="button"
                                class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white/25 bg-white/10 px-3 text-sm font-medium text-white hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                <Menu class="size-4" aria-hidden="true" />
                                <span>Menu</span>
                            </button>
                        {/snippet}
                    </SheetTrigger>
                    <SheetContent
                        side="right"
                        class="w-72 border-(--bbp-border) bg-(--bbp-bg) text-(--bbp-text)"
                    >
                        <SheetHeader>
                            <SheetTitle class="text-left text-(--bbp-navy)">
                                {brand.shortName}
                            </SheetTitle>
                        </SheetHeader>
                        <div class="mt-6 flex flex-col gap-1">
                            {#each navItems as item (item.href)}
                                {@const active = isActiveRoute(item.href)}
                                <Link
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    onclick={handleMobileNavClick}
                                    class="flex min-h-11 items-center rounded-md px-3 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue) {active
                                        ? 'bg-(--bbp-surface) font-semibold text-(--bbp-navy)'
                                        : 'text-(--bbp-text) hover:bg-(--bbp-surface)'}"
                                >
                                    {item.label}
                                </Link>
                            {/each}
                            <div class="mt-4 border-t border-(--bbp-border) pt-4">
                                <Link
                                    href={toUrl(
                                        isAuthenticated ? dashboard() : login(),
                                    )}
                                    onclick={handleMobileNavClick}
                                    class="flex min-h-11 w-full items-center justify-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white hover:bg-[#082E70]"
                                >
                                    {isAuthenticated
                                        ? 'Buka Dashboard'
                                        : 'Masuk / Daftar Peserta'}
                                </Link>
                            </div>
                        </div>
                    </SheetContent>
                </Sheet>
            </div>
        </div>
    </div>
</header>
