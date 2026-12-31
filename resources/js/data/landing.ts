export type WaveStatus = 'Dibuka' | 'Segera' | 'Selesai';
export type MilestoneStatus = 'completed' | 'active' | 'upcoming';
export type MilestoneIcon =
    | 'user-plus'
    | 'file-up'
    | 'user-check'
    | 'calendar-days'
    | 'id-card'
    | 'play-circle'
    | 'book-open'
    | 'clipboard-check'
    | 'award'
    | 'graduation-cap';

export interface NavItem {
    label: string;
    href: string;
}

export interface HeroSlidePromoHighlight {
    label: string;
    value: string;
}

export interface HeroSlidePromo {
    eyebrow: string;
    title: string;
    badge?: string;
    image?: string;
    imageAlt?: string;
    description?: string;
    highlights?: HeroSlidePromoHighlight[];
    ctaLabel: string;
    ctaHref: string;
}

export type HeroSlideLayout = 'split' | 'image';

export interface HeroSlide {
    id: string;
    layout?: HeroSlideLayout;
    image?: string | null;
    imageAlt?: string | null;
    ctaHref?: string | null;
    tag: string;
    headline: string;
    subtext: string;
    promo: HeroSlidePromo;
}

export interface RegistrationStep {
    step: string;
    title: string;
    description: string;
}

export interface WaveMilestone {
    stage: string;
    date: string;
    detail: string;
    icon: MilestoneIcon;
    status: MilestoneStatus;
}

export interface Wave {
    id: string;
    name: string;
    status: WaveStatus;
    period: string;
    quotaNote: string;
    milestones: WaveMilestone[];
}

export interface CoursePackage {
    id: string;
    name: string;
    category: 'Produktivitas & Desain' | 'Hardware & Otomasi';
    sessions: number;
    perSessionFee: string;
    tuitionTotal: string;
    registrationFee: string;
    examFee?: string;
    grossTotal?: string;
    discountPercent?: number;
    discountAmount?: string;
    savingsAmount?: string | null;
    totalAfterDiscount?: string;
    totalFee: string;
    discountNote?: string | null;
    quota?: number;
    hasFinalProject?: boolean;
    summary: string;
    coverUrl?: string | null;
    coverSlides?: string[];
    outputs: string[];
    featured?: boolean;
}

export interface CurriculumTopic {
    meeting: string;
    title: string;
    targets: string[];
    deliverable: string;
    coverUrl?: string | null;
    hasAssignment?: boolean;
    isFinalProject?: boolean;
}

export interface CurriculumTrack {
    id: string;
    label: string;
    subtitle: string;
    passingScore: string;
    hasFinalProject?: boolean;
    finalProjectBrief?: string | null;
    coverUrl?: string | null;
    documents: string[];
    topics: CurriculumTopic[];
}

export interface BenefitItem {
    id: string;
    title: string;
    description: string;
    image: string;
    imageAlt: string;
}

export interface ClassSchedule {
    id: string;
    course: string;
    session1Day: string;
    session1Slots: string[];
    session2Day: string;
    session2Time: string;
}

export interface Instructor {
    id: string;
    initials: string;
    photo?: string;
    name: string;
    role: string;
    credential: string;
    focus: string;
    resume: {
        summary: string;
        expertise: string[];
        highlights: string[];
    };
}

export type BlogContentBlock =
    | string
    | { type: 'html'; html: string }
    | { type: 'paragraph'; text: string }
    | { type: 'heading'; text: string }
    | { type: 'image'; url: string; caption?: string }
    | { type: 'list'; items: string[] };

export interface BlogPost {
    id: string;
    slug?: string;
    category: 'Pengumuman' | 'Panduan' | 'Kurikulum';
    title: string;
    date: string;
    summary: string;
    coverUrl?: string | null;
    content: BlogContentBlock[];
}

export interface FaqItem {
    id: string;
    question: string;
    answer: string;
}

export interface ReviewItem {
    id: string;
    author: string;
    role: string;
    quote: string;
}

export interface ReviewsSectionData {
    mode: 'placeholder' | 'published';
    badge: string;
    headline: string;
    description: string;
    statusTitle: string;
    statusSubtitle: string;
    items: ReviewItem[];
}

export interface SectionWrapper<T> {
    payload: T;
    is_visible: boolean;
}

export interface AcademyBrand {
    name: string;
    shortName: string;
    subtitle: string;
    tagline: string;
    motto: string;
    permitNumber: string;
    guarantee: string;
    minAge: string;
    graduationDocs: string[];
}

export interface AnnouncementData {
    badge: string;
    text: string;
    targetIsoDate: string;
    ctaLabel: string;
    ctaHref: string;
}

export interface ScheduleInfo {
    period: string;
    requirement: string;
    flexibilityNote: string;
}

export interface HelpdeskData {
    hours: string;
    phoneDisplay: string;
    whatsappUrl: string;
    email: string;
    instagramHandle: string;
    instagramUrl: string;
    websites: string[];
    address: string;
}

export interface FacilityItem {
    label: string;
    image?: string | null;
}

export interface MerchandiseItem {
    name: string;
    price: number;
    image?: string | null;
}

export interface MerchandiseSectionData {
    title: string;
    subtitle: string;
    items: MerchandiseItem[];
}

export interface LandingContent {
    sections: {
        brand: SectionWrapper<AcademyBrand>;
        announcement: SectionWrapper<AnnouncementData>;
        hero_slides: SectionWrapper<HeroSlide[]>;
        registration_steps: SectionWrapper<RegistrationStep[]>;
        waves: SectionWrapper<Wave[]>;
        payment_notes: SectionWrapper<string[]>;
        schedule_info: SectionWrapper<ScheduleInfo>;
        facilities_requirements: SectionWrapper<{
            facilities: Array<string | FacilityItem>;
            requirements: string[];
        }>;
        merchandise?: SectionWrapper<MerchandiseSectionData>;
        instructors: SectionWrapper<Instructor[]>;
        reviews: SectionWrapper<ReviewsSectionData>;
        faqs: SectionWrapper<FaqItem[]>;
        helpdesk: SectionWrapper<HelpdeskData>;
    };
    packages: CoursePackage[];
    curricula: CurriculumTrack[];
    schedules: ClassSchedule[];
    blogPosts: BlogPost[];
}

export const navItems: NavItem[] = [
    { label: 'Beranda', href: '/' },
    { label: 'Kelas', href: '/kelas' },
    { label: 'Jadwal', href: '/jadwal' },
    { label: 'Tentang', href: '/tentang' },
    { label: 'Berita', href: '/berita' },
    { label: 'FAQ', href: '/faq' },
];
