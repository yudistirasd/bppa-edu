<script lang="ts">
    import { onMount } from 'svelte';
    import { page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AnnouncementBar from '@/components/landing/AnnouncementBar.svelte';
    import BlogSection from '@/components/landing/BlogSection.svelte';
    import CurriculumSection from '@/components/landing/CurriculumSection.svelte';
    import FacilitiesAndRequirementsSection from '@/components/landing/FacilitiesAndRequirementsSection.svelte';
    import FaqSection from '@/components/landing/FaqSection.svelte';
    import HelpdeskAndFooter from '@/components/landing/HelpdeskAndFooter.svelte';
    import HeroSection from '@/components/landing/HeroSection.svelte';
    import InstructorsSection from '@/components/landing/InstructorsSection.svelte';
    import LandingNavbar from '@/components/landing/LandingNavbar.svelte';
    import PackagesSection from '@/components/landing/PackagesSection.svelte';
    import RegistrationFlowSection from '@/components/landing/RegistrationFlowSection.svelte';
    import ReviewsSection from '@/components/landing/ReviewsSection.svelte';
    import ScheduleSection from '@/components/landing/ScheduleSection.svelte';
    import WaveTimelineSection from '@/components/landing/WaveTimelineSection.svelte';

    const isAuthenticated = $derived(Boolean(page.props.auth?.user));

    onMount(() => {
        const sections = Array.from(
            document.querySelectorAll<HTMLElement>('[data-landing-section]'),
        );
        if (
            !sections.length ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.setAttribute('data-reveal', 'visible');
                        observer.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.08, rootMargin: '0px 0px -32px 0px' },
        );

        for (const section of sections) {
            const rect = section.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.92) {
                section.setAttribute('data-reveal', 'visible');
            } else {
                section.setAttribute('data-reveal', 'pending');
                observer.observe(section);
            }
        }

        return () => observer.disconnect();
    });
</script>

<AppHead
    title="Berkah Bina Prestasi Academy - Kursus Komputer, Desain, IoT & Robotik"
>
    <meta
        name="description"
        content="Berkah Bina Prestasi Academy menyediakan kursus Microsoft Office, Desain Canva, Google Workspace, IoT ESP32, dan Robotik Arduino untuk usia minimal 9 tahun dengan garansi dibimbing sampai bisa."
    />
</AppHead>

<div
    id="top"
    class="min-h-screen bg-[var(--bbp-bg)] text-[var(--bbp-text)] antialiased"
>
    <AnnouncementBar />
    <LandingNavbar {isAuthenticated} />

    <main>
        <HeroSection {isAuthenticated} />
        <RegistrationFlowSection />
        <WaveTimelineSection />
        <PackagesSection />
        <CurriculumSection />
        <ScheduleSection />
        <FacilitiesAndRequirementsSection />
        <InstructorsSection />
        <ReviewsSection />
        <BlogSection />
        <FaqSection />
    </main>

    <HelpdeskAndFooter {isAuthenticated} />
</div>
