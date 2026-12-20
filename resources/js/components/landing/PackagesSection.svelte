<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Check from '@lucide/svelte/icons/check';
    import {
        coursePackages as defaultPackages,
        paymentNotes as defaultPaymentNotes,
        type CoursePackage,
    } from '@/data/landing';
    import { toUrl } from '@/lib/utils';
    import { login } from '@/routes';

    let {
        packages = defaultPackages,
        notes = defaultPaymentNotes,
    }: {
        packages?: CoursePackage[];
        notes?: string[];
    } = $props();
</script>

<section
    id="paket-kursus"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Paket Pembelajaran &amp; Rincian Biaya
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                Transparansi biaya pertemuan dan pendaftaran sebelum memilih
                paket. Semua kelas dibimbing secara praktik sampai bisa.
            </p>
        </div>

        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            {#each packages as pkg (pkg.id)}
                <article
                    class="flex flex-col justify-between rounded-xl border bg-[var(--bbp-bg)] p-6 {pkg.featured
                        ? 'border-[var(--bbp-blue)]'
                        : 'border-[var(--bbp-border)]'}"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span
                                class="text-xs font-semibold text-[var(--bbp-muted)]"
                            >
                                {pkg.category}
                            </span>
                            <span
                                class="rounded bg-[var(--bbp-surface)] px-2.5 py-0.5 text-xs font-semibold text-[var(--bbp-navy)]"
                            >
                                {pkg.sessions} Pertemuan
                            </span>
                        </div>

                        <h3 class="mt-2 text-xl font-bold text-[var(--bbp-text)]">
                            {pkg.name}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                            {pkg.summary}
                        </p>

                        <div
                            class="mt-5 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-4"
                        >
                            <div class="flex items-baseline justify-between">
                                <span class="text-xs font-medium text-[var(--bbp-muted)]">
                                    Total Biaya Paket
                                </span>
                                <span class="text-2xl font-bold text-[var(--bbp-navy)]">
                                    {pkg.totalFee}
                                </span>
                            </div>
                            <dl class="mt-3 space-y-1 border-t border-[var(--bbp-border)] pt-2.5 text-xs">
                                <div class="flex justify-between">
                                    <dt class="text-[var(--bbp-muted)]">
                                        {pkg.sessions}x @ {pkg.perSessionFee}
                                    </dt>
                                    <dd class="font-medium text-[var(--bbp-text)]">
                                        {pkg.tuitionTotal}
                                    </dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-[var(--bbp-muted)]">
                                        Biaya Pendaftaran
                                    </dt>
                                    <dd class="font-medium text-[var(--bbp-text)]">
                                        {pkg.registrationFee}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <ul class="mt-4 space-y-2 text-sm text-[var(--bbp-text)]">
                            {#each pkg.outputs as output (output)}
                                <li class="flex items-start gap-2">
                                    <Check
                                        class="mt-0.5 size-4 shrink-0 text-[var(--bbp-navy)]"
                                        aria-hidden="true"
                                    />
                                    <span>{output}</span>
                                </li>
                            {/each}
                        </ul>
                    </div>

                    <div class="mt-6 flex flex-col gap-2">
                        <Link
                            href={toUrl(login())}
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-[#0B3D91] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#082E70] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                        >
                            Daftar {pkg.name}
                        </Link>
                        <a
                            href="#kurikulum-materi"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-[var(--bbp-border)] px-4 text-sm font-medium text-[var(--bbp-text)] transition-colors hover:border-[var(--bbp-blue)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                        >
                            Lihat Materi Kelas
                        </a>
                    </div>
                </article>
            {/each}
        </div>

        <div
            class="mt-6 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-4 text-sm text-[var(--bbp-muted)]"
        >
            <p class="font-semibold text-[var(--bbp-text)]">
                Ketentuan Pembayaran &amp; Akses Modul:
            </p>
            <ul class="mt-1.5 list-disc space-y-1 pl-5">
                {#each notes as note (note)}
                    <li>{note}</li>
                {/each}
            </ul>
        </div>
    </div>
</section>
