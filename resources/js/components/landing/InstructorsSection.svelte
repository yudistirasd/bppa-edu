<script lang="ts">
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogTitle,
    } from '@/components/ui/dialog';
    import {
        instructors as defaultInstructors,
        type Instructor,
    } from '@/data/landing';

    let {
        instructorsList = defaultInstructors,
    }: {
        instructorsList?: Instructor[];
    } = $props();

    let selectedInstructor = $state<Instructor | null>(null);
    let modalOpen = $state(false);

    function openResume(person: Instructor): void {
        selectedInstructor = person;
        modalOpen = true;
    }
</script>

<section
    id="profil-instruktur"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Tim Instruktur
            </h2>
            <p class="mt-1.5 text-sm text-[var(--bbp-muted)]">
                Klik Lihat Profile untuk mengetahui bidang keahlian dan fokus
                pembimbingan.
            </p>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {#each instructorsList as person (person.id)}
                <article
                    class="flex flex-col justify-between rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex flex-col items-center text-center">
                        {#if person.photo}
                            <img
                                src={person.photo}
                                alt={`Foto profil ${person.name}`}
                                class="size-20 rounded-full border-2 border-[var(--bbp-border)] bg-white object-cover object-top"
                            />
                        {:else}
                            <div
                                class="flex size-20 items-center justify-center rounded-full border-2 border-[var(--bbp-border)] bg-[#0B3D91] text-lg font-bold text-white"
                                aria-hidden="true"
                            >
                                {person.initials}
                            </div>
                        {/if}

                        <h3 class="mt-3.5 text-base font-bold text-[var(--bbp-text)]">
                            {person.name}
                        </h3>
                        <p class="mt-1 text-xs font-medium text-[var(--bbp-navy)]">
                            {person.focus}
                        </p>
                    </div>

                    <button
                        type="button"
                        onclick={() => openResume(person)}
                        class="mt-5 inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-md border border-[var(--bbp-navy)] px-4 text-sm font-semibold text-[var(--bbp-navy)] transition-all duration-200 hover:bg-[#0B3D91] hover:text-white active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                    >
                        Lihat Profile
                    </button>
                </article>
            {/each}
        </div>
    </div>
</section>

<Dialog bind:open={modalOpen}>
    <DialogContent
        class="max-w-lg border-[var(--bbp-border)] bg-[var(--bbp-bg)] text-[var(--bbp-text)]"
    >
        {#if selectedInstructor}
            <div class="flex items-center gap-3.5">
                {#if selectedInstructor.photo}
                    <img
                        src={selectedInstructor.photo}
                        alt={`Foto profil ${selectedInstructor.name}`}
                        class="size-14 rounded-full border border-[var(--bbp-border)] bg-white object-cover object-top"
                    />
                {:else}
                    <div
                        class="flex size-14 shrink-0 items-center justify-center rounded-full bg-[#0B3D91] text-base font-bold text-white"
                        aria-hidden="true"
                    >
                        {selectedInstructor.initials}
                    </div>
                {/if}
                <div>
                    <DialogTitle class="text-lg font-bold text-[var(--bbp-text)]">
                        {selectedInstructor.name}
                    </DialogTitle>
                    <DialogDescription class="text-xs font-medium text-[var(--bbp-navy)]">
                        {selectedInstructor.role} | {selectedInstructor.credential}
                    </DialogDescription>
                </div>
            </div>

            <div class="mt-3 space-y-4 text-sm">
                <p class="leading-relaxed text-[var(--bbp-muted)]">
                    {selectedInstructor.resume.summary}
                </p>

                <div>
                    <p class="font-bold text-[var(--bbp-text)]">
                        Bidang Keahlian
                    </p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-[var(--bbp-muted)]">
                        {#each selectedInstructor.resume.expertise as skill (skill)}
                            <li>{skill}</li>
                        {/each}
                    </ul>
                </div>

                <div
                    class="rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-surface)] p-3.5"
                >
                    <p class="text-xs font-bold text-[var(--bbp-navy)]">
                        Riwayat Pekerjaan &amp; Pencapaian
                    </p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-xs text-[var(--bbp-text)]">
                        {#each selectedInstructor.resume.highlights as item (item)}
                            <li>{item}</li>
                        {/each}
                    </ul>
                </div>
            </div>

            <div class="mt-5 flex justify-end border-t border-[var(--bbp-border)] pt-4">
                <button
                    type="button"
                    onclick={() => (modalOpen = false)}
                    class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-md bg-[#0B3D91] px-5 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#082E70] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--bbp-blue)]"
                >
                    Tutup
                </button>
            </div>
        {/if}
    </DialogContent>
</Dialog>
