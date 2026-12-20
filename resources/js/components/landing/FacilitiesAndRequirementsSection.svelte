<script lang="ts">
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ClipboardList from '@lucide/svelte/icons/clipboard-list';
    import {
        academyBrand as defaultBrand,
        facilities as defaultFacilities,
        requirements as defaultRequirements,
        type AcademyBrand,
    } from '@/data/landing';

    let {
        brand = defaultBrand,
        facilitiesList = defaultFacilities,
        requirementsList = defaultRequirements,
    }: {
        brand?: AcademyBrand;
        facilitiesList?: string[];
        requirementsList?: string[];
    } = $props();
</script>

<section
    id="fasilitas-persyaratan"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-bg)] py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <h2
                    class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
                >
                    Fasilitas &amp; Persyaratan
                </h2>
                <p class="mt-1.5 text-sm text-[var(--bbp-muted)]">
                    Dukungan belajar tatap muka yang aman dengan laporan rutin ke
                    orang tua.
                </p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div
                        class="rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-5"
                    >
                        <h3
                            class="flex items-center gap-2 text-base font-bold text-[var(--bbp-navy)]"
                        >
                            <CheckCircle2 class="size-4" aria-hidden="true" />
                            Fasilitas Peserta
                        </h3>
                        <ul class="mt-3 space-y-2 text-sm text-[var(--bbp-text)]">
                            {#each facilitiesList as item (item)}
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-2 size-1.5 shrink-0 rounded-full bg-[var(--bbp-blue)]"
                                        aria-hidden="true"
                                    ></span>
                                    <span>{item}</span>
                                </li>
                            {/each}
                        </ul>
                    </div>

                    <div
                        class="flex flex-col justify-between rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-5"
                    >
                        <div>
                            <h3
                                class="flex items-center gap-2 text-base font-bold text-[var(--bbp-navy)]"
                            >
                                <ClipboardList
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                Persyaratan
                            </h3>
                            <ul class="mt-3 space-y-2 text-sm text-[var(--bbp-text)]">
                                {#each requirementsList as req (req)}
                                    <li class="flex items-start gap-2">
                                        <span
                                            class="mt-2 size-1.5 shrink-0 rounded-full bg-[var(--bbp-gold)]"
                                            aria-hidden="true"
                                        ></span>
                                        <span>{req}</span>
                                    </li>
                                {/each}
                            </ul>
                        </div>

                        <div
                            class="mt-4 rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] px-4 py-3 text-xs"
                        >
                            <p class="font-bold text-[var(--bbp-navy)]">
                                {brand.guarantee}
                            </p>
                            <p class="mt-0.5 text-[var(--bbp-muted)]">
                                Pendampingan bertahap hingga proyek selesai
                                mandiri.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div
                    class="overflow-hidden rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-3"
                >
                    <img
                        src="/images/class-activity.jpg"
                        alt="Ilustrasi perangkat belajar komputer, desain, IoT, dan sertifikat BBP Academy"
                        class="aspect-[4/3] w-full rounded-lg object-cover"
                    />
                </div>
            </div>
        </div>
    </div>
</section>
