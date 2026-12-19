<script lang="ts">
    import { offlineSchedules } from '@/data/landing';
</script>

<section
    id="jadwal-kelas"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-10 sm:py-14"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <h2
                class="text-2xl font-bold tracking-tight text-[var(--bbp-text)] sm:text-3xl"
            >
                Jadwal Kelas Offline
            </h2>
            <p class="mt-1.5 text-sm text-[var(--bbp-muted)]">
                Pilihan sesi belajar mingguan Senin sampai Sabtu.
            </p>
        </div>

        <div
            class="mt-6 hidden overflow-x-auto rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] md:block"
        >
            <table class="w-full border-collapse text-left text-sm">
                <thead
                    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)]"
                >
                    <tr>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-navy)]">
                            Hari
                        </th>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-text)]">
                            Office
                        </th>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-text)]">
                            Canva
                        </th>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-text)]">
                            IoT
                        </th>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-text)]">
                            Robotik
                        </th>
                        <th class="px-4 py-3 font-bold text-[var(--bbp-text)]">
                            Google Workspace
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--bbp-border)]">
                    {#each offlineSchedules as row (row.day)}
                        <tr>
                            <td class="px-4 py-3 font-semibold text-[var(--bbp-text)]">
                                {row.day}
                            </td>
                            <td class="px-4 py-3 text-[var(--bbp-muted)]">
                                {row.office}
                            </td>
                            <td class="px-4 py-3 text-[var(--bbp-muted)]">
                                {row.canva}
                            </td>
                            <td class="px-4 py-3 text-[var(--bbp-muted)]">
                                {row.iot}
                            </td>
                            <td class="px-4 py-3 text-[var(--bbp-muted)]">
                                {row.robotik}
                            </td>
                            <td class="px-4 py-3 text-[var(--bbp-muted)]">
                                {row.workspace}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="mt-6 grid gap-3 md:hidden">
            {#each offlineSchedules as row (row.day)}
                <div
                    class="rounded-lg border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-4 text-sm"
                >
                    <h3 class="font-bold text-[var(--bbp-navy)]">{row.day}</h3>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                        <div>
                            <dt class="text-[var(--bbp-muted)]">Office</dt>
                            <dd class="font-medium text-[var(--bbp-text)]">
                                {row.office}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[var(--bbp-muted)]">Canva</dt>
                            <dd class="font-medium text-[var(--bbp-text)]">
                                {row.canva}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[var(--bbp-muted)]">IoT</dt>
                            <dd class="font-medium text-[var(--bbp-text)]">
                                {row.iot}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[var(--bbp-muted)]">Robotik</dt>
                            <dd class="font-medium text-[var(--bbp-text)]">
                                {row.robotik}
                            </dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-[var(--bbp-muted)]">
                                Google Workspace
                            </dt>
                            <dd class="font-medium text-[var(--bbp-text)]">
                                {row.workspace}
                            </dd>
                        </div>
                    </dl>
                </div>
            {/each}
        </div>
    </div>
</section>
