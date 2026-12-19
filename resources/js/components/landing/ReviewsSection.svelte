<script lang="ts">
    import MessageSquareQuote from '@lucide/svelte/icons/message-square-quote';
</script>

<section
    id="review-peserta"
    data-landing-section
    class="border-b border-[var(--bbp-border)] bg-[var(--bbp-surface)] py-12 sm:py-16"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-6 rounded-xl border border-[var(--bbp-border)] bg-[var(--bbp-bg)] p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--bbp-navy)]">
                    <MessageSquareQuote class="size-4" aria-hidden="true" />
                    <span>Review Peserta &amp; Orang Tua</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[var(--bbp-text)]">
                    Ulasan Terverifikasi Akan Ditampilkan Setelah Gelombang 1 Berjalan
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--bbp-muted)]">
                    Untuk menjaga keaslian informasi, BBP Academy hanya
                    menampilkan ulasan nyata dari peserta dan wali murid yang
                    telah mengikuti kelas. Data review akan diperbarui otomatis
                    setelah evaluasi gelombang pertama selesai.
                </p>
            </div>

            <div
                class="shrink-0 rounded-lg border border-dashed border-[var(--bbp-border)] bg-[var(--bbp-surface)] px-5 py-4 text-sm text-[var(--bbp-muted)]"
            >
                <p class="font-semibold text-[var(--bbp-text)]">
                    Status: Menunggu Data Asli
                </p>
                <p class="mt-1 text-xs">
                    Slot siap diisi testimoni resmi peserta &amp; wali murid.
                </p>
            </div>
        </div>
    </div>
</section>
