<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Globe from '@lucide/svelte/icons/globe';
    import HelpCircle from '@lucide/svelte/icons/help-circle';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Phone from '@lucide/svelte/icons/phone';
    import {
        navItems,
        type AcademyBrand,
        type HelpdeskData,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    let {
        isAuthenticated = false,
        brand,
        helpdeskData,
    }: {
        isAuthenticated?: boolean;
        brand?: AcademyBrand;
        helpdeskData?: HelpdeskData;
    } = $props();
</script>

<section
    class="border-b border-(--bbp-border) bg-(--bbp-bg) py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="grid gap-6 rounded-xl border border-(--bbp-border) bg-[#0B3D91] p-6 text-white sm:p-8 lg:grid-cols-12 lg:items-center"
        >
            <div class="lg:col-span-7">
                <p
                    class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-amber-300"
                >
                    <HelpCircle class="size-4" aria-hidden="true" />
                    Layanan Bantuan &amp; Pendaftaran
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                    Siap Bergabung di {brand?.shortName ?? ''}?
                </h2>
                <p class="mt-2 text-sm text-slate-200">
                    {brand?.tagline ?? ''}. Jam layanan: {helpdeskData?.hours ?? ''}.
                </p>
            </div>

            <div
                class="flex flex-col gap-3 sm:flex-row lg:col-span-5 lg:justify-end"
            >
                <Link
                    href={toUrl(isAuthenticated ? dashboard() : login())}
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-white px-5 text-sm font-bold text-[#0B3D91] transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                >
                    {isAuthenticated ? 'Buka Dashboard' : 'Daftar Sekarang'}
                </Link>
                <a
                    href={helpdeskData?.whatsappUrl ?? '#'}
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-white/40 px-5 text-sm font-semibold text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                >
                    <Phone class="size-4" aria-hidden="true" />
                    <span>WhatsApp Admin</span>
                </a>
            </div>
        </div>
    </div>
</section>

<footer class="bg-(--bbp-surface) py-10 text-sm text-(--bbp-muted)">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    <img
                        src="/logo-sm.webp"
                        alt="Logo Berkah Bina Prestasi Academy"
                        width="72"
                        height="44"
                        class="h-11 w-auto rounded bg-white p-0.5 object-contain"
                    />
                    <div>
                        <p class="text-base font-bold text-(--bbp-navy)">
                            Berkah Bina Prestasi Academy
                        </p>
                        <p class="text-xs font-medium text-(--bbp-text)">
                            {brand?.subtitle ?? ''}
                        </p>
                    </div>
                </div>

                <p class="mt-3 text-xs font-semibold text-(--bbp-navy)">
                    "{brand?.tagline ?? ''}"
                </p>
                <p class="mt-1 text-xs italic">
                    "{brand?.motto ?? ''}"
                </p>

                <div class="mt-4 flex items-start gap-2 text-xs leading-relaxed">
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-(--bbp-navy)"
                        aria-hidden="true"
                    />
                    <span>{helpdeskData?.address ?? ''}</span>
                </div>
            </div>

            <div class="md:col-span-4">
                <p class="font-bold text-(--bbp-text)">Kontak Resmi</p>
                <ul class="mt-3 space-y-2.5 text-xs">
                    <li class="flex items-center gap-2">
                        <Phone
                            class="size-4 shrink-0 text-(--bbp-navy)"
                            aria-hidden="true"
                        />
                        <a
                            href={helpdeskData?.whatsappUrl ?? '#'}
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:text-(--bbp-navy) hover:underline"
                        >
                            {helpdeskData?.phoneDisplay ?? ''} (WhatsApp / Telp)
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <Mail
                            class="size-4 shrink-0 text-(--bbp-navy)"
                            aria-hidden="true"
                        />
                        <a
                            href={`mailto:${helpdeskData?.email ?? ''}`}
                            class="hover:text-(--bbp-navy) hover:underline"
                        >
                            {helpdeskData?.email ?? ''}
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <Globe
                            class="size-4 shrink-0 text-(--bbp-navy)"
                            aria-hidden="true"
                        />
                        <span>
                            Website: {(helpdeskData?.websites ?? []).join(' / ')}
                        </span>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-4 shrink-0 text-(--bbp-navy)"
                            aria-hidden="true"
                        >
                            <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                            <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                        </svg>
                        <a
                            href={helpdeskData?.instagramUrl ?? '#'}
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:text-(--bbp-navy) hover:underline"
                        >
                            Instagram: {helpdeskData?.instagramHandle ?? ''}
                        </a>
                    </li>
                </ul>
            </div>

            <div class="md:col-span-3">
                <p class="font-bold text-(--bbp-text)">
                    Navigasi &amp; Portal
                </p>
                <ul class="mt-3 grid grid-cols-2 gap-1 text-xs">
                    {#each navItems as item (item.href)}
                        <li>
                            <Link
                                href={item.href}
                                class="inline-flex min-h-11 items-center hover:text-(--bbp-navy) hover:underline md:min-h-6"
                            >
                                {item.label}
                            </Link>
                        </li>
                    {/each}
                </ul>
                <div class="mt-4 flex flex-col gap-1.5 border-t border-(--bbp-border) pt-3 text-xs font-semibold">
                    <Link
                        href={toUrl(login())}
                        class="inline-flex min-h-11 items-center text-(--bbp-navy) hover:underline md:min-h-6"
                    >
                        Masuk / Daftar
                    </Link>
                </div>
            </div>
        </div>

        <div
            class="mt-8 flex flex-col justify-between gap-3 border-t border-(--bbp-border) pt-6 text-xs sm:flex-row sm:items-center"
        >
            <span>
                &copy; {new Date().getFullYear()} {brand?.shortName ?? ''} ({brand?.name ?? ''}).
            </span>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <Link
                    href="/privacy-policy"
                    class="hover:text-(--bbp-navy) hover:underline"
                >
                    Kebijakan Privasi
                </Link>
                <Link
                    href="/terms-of-service"
                    class="hover:text-(--bbp-navy) hover:underline"
                >
                    Syarat &amp; Ketentuan
                </Link>
                <span class="text-(--bbp-text)">
                    {brand?.permitNumber ?? ''}
                </span>
            </div>
        </div>
    </div>
</footer>
