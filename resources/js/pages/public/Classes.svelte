<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import BenefitsSection from '@/components/landing/BenefitsSection.svelte';
    import PackagesSection from '@/components/landing/PackagesSection.svelte';
    import PublicLayout from '@/layouts/PublicLayout.svelte';
    import type { LandingContent } from '@/data/landing';

    let {
        landingContent,
    }: {
        landingContent?: LandingContent;
    } = $props();
</script>

<AppHead title="Program & Paket Kelas - BBP Academy">
    <meta
        name="description"
        content="Daftar lengkap kelas Microsoft Office, Desain Canva, Google Workspace, IoT ESP32, dan Robotik Arduino beserta biaya dan materi tiap pertemuan."
    />
</AppHead>

<PublicLayout {landingContent}>
    <section class="border-b border-[var(--bbp-border)] bg-[#0B3D91] py-10 text-white sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">
                Katalog Program
            </p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-tight sm:text-4xl">
                Kelas &amp; Paket Pembelajaran
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                Pilih program yang sesuai kebutuhan sekolah, kerja, maupun minat teknologi. Setiap kelas dilengkapi cover modul, jadwal praktik, dan pendampingan hingga lulus.
            </p>
        </div>
    </section>

    <PackagesSection
        packages={landingContent?.packages}
        notes={landingContent?.sections?.payment_notes?.payload}
        showFilters={true}
    />

    <BenefitsSection />
</PublicLayout>
