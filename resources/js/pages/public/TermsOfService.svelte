<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import {
        academyBrand as defaultBrand,
        helpdesk as defaultHelpdesk,
        type LandingContent,
    } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();

    const brand = $derived(
        landingContent?.sections?.brand?.payload ?? defaultBrand,
    );
    const helpdesk = $derived(
        landingContent?.sections?.helpdesk?.payload ?? defaultHelpdesk,
    );
</script>

<AppHead title="Syarat & Ketentuan">
    <meta
        name="description"
        content="Syarat dan Ketentuan penggunaan situs web dan layanan pembelajaran {brand.shortName}."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section
        class="border-b border-(--bbp-border) bg-[#0B3D91] py-10 text-white sm:py-12"
    >
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <p
                class="text-xs font-semibold uppercase tracking-wide text-amber-300"
            >
                Legal &amp; Ketentuan
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Syarat &amp; Ketentuan
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                Terakhir diperbarui: 26 Desember 2026
            </p>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div
                class="space-y-8 rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-6 text-sm leading-relaxed text-(--bbp-text) sm:p-8"
            >
                <p>
                    Dengan mengakses atau menggunakan situs web dan layanan
                    {brand.shortName} ({brand.name}), Anda dianggap telah
                    membaca, memahami, dan menyetujui Syarat &amp; Ketentuan
                    berikut ini.
                </p>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        1. Penggunaan Layanan
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Layanan kami disediakan untuk keperluan informasi,
                        pendaftaran kursus, dan akses materi pembelajaran. Anda
                        setuju menggunakan situs ini secara wajar, sah, dan
                        tidak melanggar hukum yang berlaku.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        2. Akun Pengguna
                    </h2>
                    <ul class="list-disc space-y-1.5 pl-5 text-(--bbp-muted)">
                        <li>
                            Anda bertanggung jawab memberikan informasi yang
                            akurat dan terbaru saat mendaftar atau menggunakan
                            akun.
                        </li>
                        <li>
                            Anda bertanggung jawab menjaga kerahasiaan akses
                            akun Anda dan seluruh aktivitas yang terjadi melalui
                            akun tersebut.
                        </li>
                        <li>
                            Kami berhak menangguhkan atau menonaktifkan akun
                            apabila ditemukan penyalahgunaan atau pelanggaran
                            terhadap ketentuan ini.
                        </li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        3. Pendaftaran &amp; Pembayaran
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Informasi program, jadwal, dan biaya dapat berubah
                        sewaktu-waktu. Pendaftaran peserta dinyatakan aktif
                        setelah seluruh dokumen dan proses verifikasi pembayaran
                        disetujui oleh tim administrasi.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        4. Hak Kekayaan Intelektual
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Seluruh materi pembelajaran, modul, logo, teks, desain,
                        dan konten lainnya pada platform ini merupakan milik
                        {brand.shortName} atau pemilik lisensi terkait. Anda
                        dilarang menyalin, mendistribusikan ulang, atau
                        memperjualbelikan konten tanpa izin tertulis.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        5. Batasan Tanggung Jawab
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Kami berupaya menjaga ketersediaan dan keakuratan
                        informasi pada layanan ini, namun tidak bertanggung
                        jawab atas gangguan teknis di luar kendali kami atau
                        kerugian tidak langsung yang timbul dari penggunaan
                        situs web.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        6. Perubahan Ketentuan
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Kami dapat memperbarui Syarat &amp; Ketentuan ini kapan
                        saja. Versi terbaru akan selalu tersedia pada halaman
                        ini dan mulai berlaku sejak dipublikasikan.
                    </p>
                </div>

                <div
                    class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4"
                >
                    <h2 class="text-sm font-bold text-(--bbp-navy)">
                        Kontak Kami
                    </h2>
                    <p class="mt-1 text-xs text-(--bbp-muted)">
                        Untuk pertanyaan mengenai Syarat &amp; Ketentuan ini,
                        silakan hubungi kami melalui:
                    </p>
                    <ul class="mt-2 space-y-1 text-xs text-(--bbp-text)">
                        <li>
                            Email:
                            <a
                                href={`mailto:${helpdesk.email}`}
                                class="font-medium text-(--bbp-navy) hover:underline"
                            >
                                {helpdesk.email}
                            </a>
                        </li>
                        <li>WhatsApp / Telp: {helpdesk.phoneDisplay}</li>
                        <li>Alamat: {helpdesk.address}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</PublicLayout>
