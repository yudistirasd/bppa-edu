<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Globe from '@lucide/svelte/icons/globe';
    import HelpCircle from '@lucide/svelte/icons/help-circle';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Phone from '@lucide/svelte/icons/phone';
    import { academyBrand, helpdesk, navItems } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';
    import { login as adminLogin } from '@/routes/admin';

    let {
        isAuthenticated = false,
    }: {
        isAuthenticated?: boolean;
    } = $props();
</script>

<section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="grid gap-6 rounded-xl border border-[var(--bbp-border)] bg-[#0B3D91] p-6 text-white sm:p-8 lg:grid-cols-12 lg:items-center"
        >
            <div class="lg:col-span-7">
                <p
                    class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-amber-300"
                >
                    <HelpCircle class="size-4" aria-hidden="true" />
                    Layanan Bantuan &amp; Pendaftaran
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                    Siap Bergabung di {academyBrand.shortName}?
                </h2>
                <p class="mt-2 text-sm text-slate-200">
                    {academyBrand.tagline}. Jam layanan: {helpdesk.hours}.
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
                    href={helpdesk.whatsappUrl}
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

<footer class="bg-[var(--bbp-surface)] py-10 text-sm text-[var(--bbp-muted)]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    <img
                        src="/logo.jpeg"
                        alt="Logo BBP Academy Berkah Bina Prestasi"
                        class="h-11 w-auto rounded bg-white p-0.5 object-contain"
                    />
                    <div>
                        <p class="text-base font-bold text-[var(--bbp-navy)]">
                            {academyBrand.shortName} - {academyBrand.name}
                        </p>
                        <p class="text-xs font-medium text-[var(--bbp-text)]">
                            {academyBrand.subtitle}
                        </p>
                    </div>
                </div>

                <p class="mt-3 text-xs font-semibold text-[var(--bbp-navy)]">
                    "{academyBrand.tagline}"
                </p>
                <p class="mt-1 text-xs italic">
                    "{academyBrand.motto}"
                </p>
                <p class="mt-2 text-xs font-medium text-[var(--bbp-text)]">
                    {academyBrand.permitNumber}
                </p>

                <div class="mt-4 flex items-start gap-2 text-xs leading-relaxed">
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-[var(--bbp-navy)]"
                        aria-hidden="true"
                    />
                    <span>{helpdesk.address}</span>
                </div>
            </div>

            <div class="md:col-span-4">
                <p class="font-bold text-[var(--bbp-text)]">Kontak Resmi</p>
                <ul class="mt-3 space-y-2.5 text-xs">
                    <li class="flex items-center gap-2">
                        <Phone
                            class="size-4 shrink-0 text-[var(--bbp-navy)]"
                            aria-hidden="true"
                        />
                        <a
                            href={helpdesk.whatsappUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:text-[var(--bbp-navy)] hover:underline"
                        >
                            {helpdesk.phoneDisplay} (WhatsApp / Telp)
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <Mail
                            class="size-4 shrink-0 text-[var(--bbp-navy)]"
                            aria-hidden="true"
                        />
                        <a
                            href={`mailto:${helpdesk.email}`}
                            class="hover:text-[var(--bbp-navy)] hover:underline"
                        >
                            {helpdesk.email}
                        </a>
                    </li>
                    <li class="flex items-center gap-2">
                        <Globe
                            class="size-4 shrink-0 text-[var(--bbp-navy)]"
                            aria-hidden="true"
                        />
                        <span>
                            Website: {helpdesk.websites.join(' / ')}
                        </span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span
                            class="inline-flex size-4 shrink-0 items-center justify-center rounded border border-[var(--bbp-navy)] text-[10px] font-bold text-[var(--bbp-navy)]"
                            aria-hidden="true"
                        >
                            IG
                        </span>
                        <a
                            href={helpdesk.instagramUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:text-[var(--bbp-navy)] hover:underline"
                        >
                            Instagram: {helpdesk.instagramHandle}
                        </a>
                    </li>
                </ul>
            </div>

            <div class="md:col-span-3">
                <p class="font-bold text-[var(--bbp-text)]">
                    Navigasi &amp; Portal
                </p>
                <ul class="mt-3 grid grid-cols-2 gap-1.5 text-xs">
                    {#each navItems as item (item.href)}
                        <li>
                            <a
                                href={item.href}
                                class="inline-flex min-h-11 items-center hover:text-[var(--bbp-navy)] hover:underline md:min-h-0"
                            >
                                {item.label}
                            </a>
                        </li>
                    {/each}
                </ul>
                <div class="mt-4 flex flex-col gap-1.5 border-t border-[var(--bbp-border)] pt-3 text-xs font-semibold">
                    <Link
                        href={toUrl(login())}
                        class="inline-flex min-h-11 items-center text-[var(--bbp-navy)] hover:underline md:min-h-0"
                    >
                        Portal Peserta
                    </Link>
                    <Link
                        href={toUrl(adminLogin())}
                        class="inline-flex min-h-11 items-center text-[var(--bbp-muted)] hover:text-[var(--bbp-navy)] hover:underline md:min-h-0"
                    >
                        Portal Admin
                    </Link>
                </div>
            </div>
        </div>

        <div
            class="mt-8 flex flex-col justify-between gap-2 border-t border-[var(--bbp-border)] pt-6 text-xs sm:flex-row"
        >
            <span>
                &copy; {new Date().getFullYear()} {academyBrand.shortName} ({academyBrand.name}).
            </span>
            <span>{academyBrand.permitNumber}</span>
        </div>
    </div>
</footer>
