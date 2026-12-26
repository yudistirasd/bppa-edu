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

<AppHead title="Kebijakan Privasi">
    <meta
        name="description"
        content="Kebijakan Privasi {brand.shortName} mengenai pengumpulan, penggunaan, penyimpanan, dan perlindungan data pribadi pengguna."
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
                Legal &amp; Privasi
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Kebijakan Privasi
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
                    {brand.shortName} ({brand.name}) menghormati privasi setiap
                    pengunjung dan pengguna layanan kami. Kebijakan Privasi ini
                    menjelaskan secara umum bagaimana kami mengumpulkan,
                    menggunakan, dan melindungi informasi Anda saat mengakses
                    situs web dan portal pembelajaran kami.
                </p>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        1. Informasi yang Kami Kumpulkan
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Kami dapat mengumpulkan informasi yang Anda berikan
                        secara langsung maupun yang dihasilkan secara otomatis
                        saat menggunakan layanan, meliputi:
                    </p>
                    <ul class="list-disc space-y-1.5 pl-5 text-(--bbp-muted)">
                        <li>
                            Identitas dasar akun seperti nama lengkap, alamat
                            email, dan nomor telepon/WhatsApp.
                        </li>
                        <li>
                            Data profil dan dokumen pendaftaran peserta yang
                            diperlukan untuk administrasi kelas dan penerbitan
                            sertifikat.
                        </li>
                        <li>
                            Informasi autentikasi pihak ketiga apabila Anda
                            memilih masuk menggunakan akun Google (hanya data
                            profil dasar seperti nama, email, dan ID akun).
                        </li>
                        <li>
                            Data teknis kunjungan seperti jenis perangkat,
                            browser, halaman yang diakses, dan statistik
                            kunjungan secara agregat.
                        </li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        2. Penggunaan Informasi
                    </h2>
                    <ul class="list-disc space-y-1.5 pl-5 text-(--bbp-muted)">
                        <li>
                            Menyediakan, mengelola, dan meningkatkan layanan
                            pendaftaran serta pembelajaran.
                        </li>
                        <li>
                            Memproses autentikasi akun pengguna secara aman.
                        </li>
                        <li>
                            Berkomunikasi terkait jadwal, administrasi, dan
                            layanan bantuan peserta.
                        </li>
                        <li>
                            Menganalisis performa dan penggunaan situs secara
                            umum guna meningkatkan kualitas layanan.
                        </li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        3. Cookie &amp; Layanan Analitik
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Situs ini dapat menggunakan cookie dan layanan analitik
                        pihak ketiga (seperti Google Analytics) untuk memahami
                        statistik kunjungan secara agregat dan meningkatkan
                        pengalaman pengguna. Anda dapat mengatur atau
                        menonaktifkan cookie melalui pengaturan browser Anda.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        4. Penyimpanan &amp; Keamanan Data
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Kami menerapkan langkah-langkah teknis dan organisasi
                        yang wajar untuk melindungi informasi pribadi dari akses
                        tidak sah, perubahan, pengungkapan, atau penghapusan.
                        Kami tidak menjual atau menyewakan data pribadi pengguna
                        kepada pihak ketiga.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        5. Hak Pengguna
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Anda berhak meminta akses, pembaruan, atau penghapusan
                        data pribadi Anda yang tersimpan pada sistem kami dengan
                        menghubungi tim administrasi melalui kontak resmi di
                        bawah ini.
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-lg font-bold text-(--bbp-navy)">
                        6. Perubahan Kebijakan
                    </h2>
                    <p class="text-(--bbp-muted)">
                        Kebijakan Privasi ini dapat diperbarui dari waktu ke
                        waktu sesuai kebutuhan layanan atau ketentuan hukum yang
                        berlaku. Perubahan akan ditampilkan pada halaman ini
                        beserta tanggal pembaruan terbaru.
                    </p>
                </div>

                <div
                    class="rounded-lg border border-(--bbp-border) bg-(--bbp-bg) p-4"
                >
                    <h2 class="text-sm font-bold text-(--bbp-navy)">
                        Kontak Kami
                    </h2>
                    <p class="mt-1 text-xs text-(--bbp-muted)">
                        Jika Anda memiliki pertanyaan terkait Kebijakan Privasi
                        ini, silakan hubungi kami melalui:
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
