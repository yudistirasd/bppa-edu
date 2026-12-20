<script lang="ts">
    import {
        registrationSteps as defaultSteps,
        type RegistrationStep,
    } from '@/data/landing';

    let {
        steps = defaultSteps,
    }: {
        steps?: RegistrationStep[];
    } = $props();
</script>

<section
    id="alur-pendaftaran"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl">
                Alur Pendaftaran Peserta
            </h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)] sm:text-base">
                Tahapan pendaftaran dari pembuatan akun hingga pengambilan kartu
                akses masuk kelas.
            </p>
        </div>

        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {#each steps as item (item.step)}
                <li
                    class="flex flex-col rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-5"
                >
                    <span
                        class="inline-flex w-fit items-center rounded bg-[#0B3D91] px-2.5 py-1 text-xs font-bold text-white"
                    >
                        Tahap {item.step}
                    </span>
                    <h3 class="mt-3 text-base font-bold text-[var(--bbp-text)]">
                        {item.title}
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                        {item.description}
                    </p>
                </li>
            {/each}
        </ol>
    </div>
</section>
