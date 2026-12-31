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

export type AcademyBrand = typeof academyBrand;
export type AnnouncementData = typeof announcement;
export type ScheduleInfo = typeof scheduleInfo;
export type HelpdeskData = typeof helpdesk;

export interface FacilityItem {
    label: string;
    image?: string | null;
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

export const academyBrand = {
    name: 'Berkah Bina Prestasi',
    shortName: 'BBP Academy',
    subtitle: 'Computer Course | Robotics | Digital Skills',
    tagline: 'Investasi Terjangkau, Pelayanan Ramah dan Kualitas Terjamin',
    motto: 'Keberhasilan dan kepuasan konsumen itu moto kami',
    permitNumber: 'Nomor Ijin: PM.06.04/191/SA/VIII/2025',
    guarantee: 'Garansi dibimbing sampai bisa',
    minAge: 'Minimal 9 tahun (Kelas 4 SD)',
    graduationDocs: [
        'Sertifikat Kelulusan',
        'Transkrip Nilai',
        'Portofolio Karya',
    ],
};

export const heroSlides: HeroSlide[] = [
    {
        id: 'slide-1',
        tag: 'Office & Google Workspace',
        headline: 'Kuasai Administrasi Kerja & Sekolah Berbasis Proyek Nyata',
        subtext:
            'Praktik Word, Excel Dashboard, hingga Google Workspace dalam 8 pertemuan terstruktur.',
        promo: {
            eyebrow: 'Promo Gelombang 1',
            title: 'Office & Google Workspace',
            badge: 'Dibuka',
            image: '/images/class-activity.jpg',
            imageAlt: 'Suasana praktik kelas komputer BBP Academy',
            description:
                'Pendaftaran online 21 - 31 Des 2026, mulai kelas 11 Jan 2027. Kuota terbatas 20 peserta.',
            ctaLabel: 'Lihat Paket & Investasi',
            ctaHref: '#paket-kursus',
        },
    },
    {
        id: 'slide-2',
        tag: 'Desain Grafis Canva',
        headline: 'Bangun 20 Karya Portofolio Desain & Video Promosi Digital',
        subtext:
            'Dari poster, brosur cetak, identitas merek, hingga konten video siap publikasi.',
        promo: {
            eyebrow: 'Promo Program',
            title: 'Kelas Desain Grafis Canva',
            badge: '8 Pertemuan',
            description:
                'Belajar terarah membuat 20 karya siap pakai untuk kebutuhan sekolah, UMKM, dan portofolio.',
            highlights: [
                { label: 'Pendaftaran Online', value: '21 - 31 Des 2026' },
                { label: 'Mulai Kursus', value: '11 Jan 2027' },
                { label: 'Target Kuota', value: 'Kuota: 20 peserta' },
            ],
            ctaLabel: 'Lihat Kurikulum Desain',
            ctaHref: '#kurikulum-materi',
        },
    },
    {
        id: 'slide-3',
        tag: 'IoT ESP32 & Robotik Arduino',
        headline: 'Rakit Smart Home, Sensor IoT & Robot Kompetisi dari Nol',
        subtext:
            '12 pertemuan praktik elektronika, coding Arduino, dan simulasi turnamen.',
        promo: {
            eyebrow: 'Info Gelombang Aktif',
            title: 'Gelombang 1 - Hardware & Otomasi',
            badge: '12 Pertemuan',
            description:
                'Praktik langsung merakit proyek IoT ESP32 serta robot Arduino dengan pendampingan intensif.',
            highlights: [
                { label: 'Pendaftaran Online', value: '21 - 31 Des 2026' },
                { label: 'Mulai Kursus', value: '11 Jan 2027' },
                { label: 'Target Kuota', value: 'Kuota: 20 peserta' },
            ],
            ctaLabel: 'Lihat Timeline Lengkap',
            ctaHref: '#timeline-gelombang',
        },
    },
];

export const navItems: NavItem[] = [
    { label: 'Beranda', href: '/' },
    { label: 'Kelas', href: '/kelas' },
    { label: 'Jadwal', href: '/jadwal' },
    { label: 'Tentang', href: '/tentang' },
    { label: 'Berita', href: '/berita' },
    { label: 'FAQ', href: '/faq' },
];

export const benefits: BenefitItem[] = [
    {
        id: 'kartu-peserta',
        title: 'Kartu Peserta & Akses Cluster',
        description:
            'Kartu resmi absensi siswa yang sekaligus berfungsi sebagai kartu akses masuk cluster ke security.',
        image: '/images/benefits/kartu-peserta.jpg',
        imageAlt: 'Kartu peserta BBP Academy',
    },
    {
        id: 'tali-lanyard',
        title: 'Tali Lanyard Eksklusif BBP',
        description:
            'Perlengkapan identitas peserta resmi selama mengikuti kegiatan belajar tatap muka di kelas.',
        image: '/images/benefits/tali-lanyard.jpg',
        imageAlt: 'Tali lanyard peserta BBP Academy',
    },
    {
        id: 'sertifikat-transkrip',
        title: 'Sertifikat Kompetensi & Transkrip Nilai',
        description:
            'Dokumen kelulusan resmi beserta transkrip penilaian praktik untuk peserta yang memenuhi standar kelulusan.',
        image: '/images/benefits/sertifikat-transkrip.jpg',
        imageAlt: 'Sertifikat kompetensi dan transkrip nilai BBP Academy',
    },
];

export const announcement = {
    badge: 'Gelombang 1',
    text: 'Pendaftaran Online Gelombang 1: 21 - 31 Desember 2026.',
    targetIsoDate: '2026-12-31T23:59:59+07:00',
    ctaLabel: 'Lihat Timeline',
    ctaHref: '#timeline-gelombang',
};

export const registrationSteps: RegistrationStep[] = [
    {
        step: '01',
        title: 'Daftar',
        description: 'Daftar atau masuk akun peserta melalui portal resmi.',
    },
    {
        step: '02',
        title: 'Lengkapi Berkas',
        description: 'Isi biodata, kontak orang tua & tata tertib.',
    },
    {
        step: '03',
        title: 'Pilih Paket & Jadwal',
        description: 'Tentukan kelas, jadwal offline & administrasi.',
    },
    {
        step: '04',
        title: 'Ambil Kartu & Belajar',
        description: 'Ambil kartu akses cluster lalu mulai kelas.',
    },
];

export const waves: Wave[] = [
    {
        id: 'gelombang-1',
        name: 'Gelombang 1',
        status: 'Dibuka',
        period: 'Desember 2026 - Februari 2027',
        quotaNote: 'Kuota: 20 peserta',
        milestones: [
            {
                stage: 'Pendaftaran Online',
                date: '21 - 31 Des 2026',
                detail: 'Pembuatan akun peserta di website resmi.',
                icon: 'user-plus',
                status: 'completed',
            },
            {
                stage: 'Unggah Berkas & Identitas',
                date: '01 - 07 Jan 2027',
                detail: 'Pengisian data peserta, orang tua, dan surat pernyataan.',
                icon: 'file-up',
                status: 'active',
            },
            {
                stage: 'Pengumuman Akun Peserta',
                date: '08 Jan 2027',
                detail: 'Aktivasi akun portal tugas dan materi.',
                icon: 'user-check',
                status: 'upcoming',
            },
            {
                stage: 'Pemilihan Kelas & Jadwal',
                date: '09 Jan 2027',
                detail: 'Penetapan paket dan hari kelas offline.',
                icon: 'calendar-days',
                status: 'upcoming',
            },
            {
                stage: 'Pengambilan Kartu Absen & Akses',
                date: '09 - 10 Jan 2027',
                detail: 'Kartu akses cluster untuk ditunjukkan ke security.',
                icon: 'id-card',
                status: 'upcoming',
            },
            {
                stage: 'Kursus Dimulai',
                date: '11 Jan 2027',
                detail: 'Pertemuan perdana sesuai jadwal pilihan.',
                icon: 'play-circle',
                status: 'upcoming',
            },
            {
                stage: 'Periode Kursus Gelombang 1',
                date: '11 Jan - 13 Feb 2027',
                detail: '8 atau 12 pertemuan praktik + laporan ke orang tua.',
                icon: 'book-open',
                status: 'upcoming',
            },
            {
                stage: 'Ujian Kompetensi',
                date: '15 - 18 Feb 2027',
                detail: 'Ujian teori, praktik, dan presentasi proyek akhir.',
                icon: 'clipboard-check',
                status: 'upcoming',
            },
            {
                stage: 'Pengumuman Kelulusan',
                date: '19 Feb 2027',
                detail: 'Penetapan predikat Kompeten (nilai minimal 80).',
                icon: 'award',
                status: 'upcoming',
            },
            {
                stage: 'Pengambilan Sertifikat & Transkrip',
                date: '20 Feb 2027',
                detail: 'Penyerahan sertifikat, transkrip nilai & portofolio.',
                icon: 'graduation-cap',
                status: 'upcoming',
            },
        ],
    },
    {
        id: 'gelombang-2',
        name: 'Gelombang 2',
        status: 'Segera',
        period: 'Maret - April 2027 (Tentatif)',
        quotaNote: 'Dibuka setelah Gelombang 1',
        milestones: [
            {
                stage: 'Pendaftaran Online Gelombang 2',
                date: 'Maret 2027',
                detail: 'Pembukaan pendaftaran peserta baru.',
                icon: 'user-plus',
                status: 'upcoming',
            },
            {
                stage: 'Verifikasi Berkas & Kartu Akses',
                date: 'Pertengahan Maret 2027',
                detail: 'Kelengkapan identitas dan kartu akses cluster.',
                icon: 'id-card',
                status: 'upcoming',
            },
            {
                stage: 'Periode Belajar Offline',
                date: 'Akhir Maret - April 2027',
                detail: 'Pelaksanaan 8 atau 12 pertemuan praktik.',
                icon: 'book-open',
                status: 'upcoming',
            },
            {
                stage: 'Ujian Kompetensi & Sertifikasi',
                date: 'Akhir April 2027',
                detail: 'Ujian akhir dan penyerahan 3 dokumen kelulusan.',
                icon: 'graduation-cap',
                status: 'upcoming',
            },
        ],
    },
    {
        id: 'gelombang-3',
        name: 'Gelombang 3',
        status: 'Segera',
        period: 'Mei - Juni 2027 (Tentatif)',
        quotaNote: 'Periode tengah tahun',
        milestones: [
            {
                stage: 'Pendaftaran Online Gelombang 3',
                date: 'Mei 2027',
                detail: 'Pembukaan pendaftaran peserta sekolah & umum.',
                icon: 'user-plus',
                status: 'upcoming',
            },
            {
                stage: 'Verifikasi Berkas & Jadwal',
                date: 'Akhir Mei 2027',
                detail: 'Pemilihan jadwal Senin sampai Sabtu.',
                icon: 'calendar-days',
                status: 'upcoming',
            },
            {
                stage: 'Pelaksanaan Kelas & Portofolio',
                date: 'Juni 2027',
                detail: 'Pendampingan praktik hingga karya siap uji.',
                icon: 'book-open',
                status: 'upcoming',
            },
            {
                stage: 'Ujian & Pembagian Sertifikat',
                date: 'Akhir Juni 2027',
                detail: 'Penyerahan sertifikat, transkrip & portofolio.',
                icon: 'graduation-cap',
                status: 'upcoming',
            },
        ],
    },
];

export const coursePackages: CoursePackage[] = [
    {
        id: 'office',
        name: 'Paket Office',
        category: 'Produktivitas & Desain',
        sessions: 8,
        perSessionFee: 'Rp 50.000',
        tuitionTotal: 'Rp 400.000',
        registrationFee: 'Rp 150.000',
        totalFee: 'Rp 550.000',
        summary: 'Microsoft Word & Excel dari dasar hingga dashboard laporan.',
        outputs: [
            'Surat resmi, Mail Merge & CV',
            'Rumus Excel, PivotTable & Dashboard',
        ],
        featured: true,
    },
    {
        id: 'desain',
        name: 'Paket Desain Canva',
        category: 'Produktivitas & Desain',
        sessions: 8,
        perSessionFee: 'Rp 50.000',
        tuitionTotal: 'Rp 400.000',
        registrationFee: 'Rp 150.000',
        totalFee: 'Rp 550.000',
        summary: 'Desain konten media sosial, cetak, branding & video.',
        outputs: [
            'Poster, brosur, feed & brand kit',
            'Video promosi & 20 karya portofolio',
        ],
    },
    {
        id: 'workspace',
        name: 'Paket Google Workspace',
        category: 'Produktivitas & Desain',
        sessions: 8,
        perSessionFee: 'Rp 50.000',
        tuitionTotal: 'Rp 400.000',
        registrationFee: 'Rp 150.000',
        totalFee: 'Rp 550.000',
        summary: 'Kolaborasi cloud: Gmail, Drive, Docs, Sheets, Forms & Meet.',
        outputs: [
            'Integrasi Google Forms & Sheets',
            'Dashboard & administrasi digital',
        ],
    },
    {
        id: 'iot',
        name: 'Paket IoT',
        category: 'Hardware & Otomasi',
        sessions: 12,
        perSessionFee: 'Rp 50.000',
        tuitionTotal: 'Rp 600.000',
        registrationFee: 'Rp 200.000',
        totalFee: 'Rp 800.000',
        summary: 'Rangkaian elektronika, ESP32, sensor Wi-Fi & Smart Home.',
        outputs: [
            'Monitoring suhu, gerak & jarak',
            'Kontrol perangkat via smartphone',
        ],
        featured: true,
    },
    {
        id: 'robotik',
        name: 'Paket Robotik',
        category: 'Hardware & Otomasi',
        sessions: 12,
        perSessionFee: 'Rp 50.000',
        tuitionTotal: 'Rp 600.000',
        registrationFee: 'Rp 200.000',
        totalFee: 'Rp 800.000',
        summary: 'Perakitan robot Arduino, PWM, sensor & simulasi lomba.',
        outputs: ['Robot 2WD & Line Follower', 'Simulasi Robot Soccer & Sumo'],
    },
];

export const paymentNotes = [
    '2 opsi pembayaran: per paket atau langsung lunas.',
    'Modul & timeline progres terbuka penuh setelah pelunasan.',
];

export const curricula: CurriculumTrack[] = [
    {
        id: 'office',
        label: 'Office (Word & Excel)',
        subtitle: '8 Pertemuan (4 Word + 4 Excel)',
        passingScore: 'Nilai min. 80',
        documents: ['Sertifikat', 'Transkrip Nilai', 'Portofolio'],
        topics: [
            {
                meeting: 'Word 1 - 2',
                title: 'Surat Resmi, Tabel & Sertifikat',
                targets: [
                    'Kop surat, margin, header/footer & penomoran',
                    'Tabel administrasi, Merge Cells & sertifikat',
                ],
                deliverable: '3 surat resmi, formulir & sertifikat',
            },
            {
                meeting: 'Word 3 - 4',
                title: 'Makalah, CV & Mail Merge',
                targets: [
                    'Styles, daftar isi otomatis & Page Break',
                    'Mail Merge Excel ke Word & ekspor PDF',
                ],
                deliverable: 'Makalah 5+ hal, CV & surat massal',
            },
            {
                meeting: 'Excel 1 - 2',
                title: 'Pengolahan Data & Rumus Logika',
                targets: [
                    'Format as Table, Sort, Filter & format mata uang',
                    'Sel absolut, fungsi logika, gaji & kelulusan',
                ],
                deliverable: 'Database karyawan & laporan otomatis',
            },
            {
                meeting: 'Excel 3 - 4',
                title: 'PivotTable, Grafik & Dashboard',
                targets: [
                    'Conditional Formatting & Data Validation',
                    'PivotTable, PivotChart & Slicer interaktif',
                ],
                deliverable: '10 karya termasuk Dashboard Penjualan',
            },
        ],
    },
    {
        id: 'desain',
        label: 'Desain Canva',
        subtitle: '8 Pertemuan Praktik',
        passingScore: '20 Checklist Karya',
        documents: ['Sertifikat', 'Transkrip Nilai', 'Portofolio'],
        topics: [
            {
                meeting: 'Pert. 1 - 2',
                title: 'Dasar Desain & Konten Sosmed',
                targets: [
                    'Warna, tipografi, Layers & Position',
                    'Desain Feed, Story & Carousel 5 slide',
                ],
                deliverable: 'Poster, 3 Feed, 2 Story & 1 Carousel',
            },
            {
                meeting: 'Pert. 3 - 4',
                title: 'Media Promosi Cetak & Branding',
                targets: [
                    'Brosur lipat tiga, flyer, banner & bleed',
                    'Logo, palet merek, kartu nama & Brand Kit',
                ],
                deliverable: 'Brosur, 2 logo & panduan merek',
            },
            {
                meeting: 'Pert. 5 - 6',
                title: 'Dokumen Visual, Slide & Infografis',
                targets: [
                    'CV visual, invoice, kartu ID & sertifikat',
                    'Presentasi 8 slide & infografis data',
                ],
                deliverable: 'Slide 8 halaman & infografis',
            },
            {
                meeting: 'Pert. 7 - 8',
                title: 'Video Promosi & Ujian Portofolio',
                targets: [
                    'Video editor Canva, audio & ekspor MP4',
                    'Presentasi paket branding & ujian akhir',
                ],
                deliverable: 'Video Reels/TikTok & portofolio utuh',
            },
        ],
    },
    {
        id: 'workspace',
        label: 'Google Workspace',
        subtitle: '8 Pertemuan',
        passingScore: 'Nilai min. 80',
        documents: ['Sertifikat', 'Transkrip Nilai', 'Portofolio'],
        topics: [
            {
                meeting: 'Pert. 1 - 2',
                title: 'Gmail, Drive & Google Docs',
                targets: [
                    'Email resmi, struktur folder & hak akses Drive',
                    'Docs: Styles, daftar isi & kolaborasi real-time',
                ],
                deliverable: 'Folder Drive, surat & proposal',
            },
            {
                meeting: 'Pert. 3 - 4',
                title: 'Google Sheets & Dashboard',
                targets: [
                    'Validasi data, SUM/IF/COUNTIF & SUMIFS',
                    'VLOOKUP/XLOOKUP, Pivot Table & grafik',
                ],
                deliverable: 'Database siswa & dashboard 2 grafik',
            },
            {
                meeting: 'Pert. 5 - 6',
                title: 'Google Slides & Forms',
                targets: [
                    'Presentasi profil lembaga & diagram',
                    'Formulir pendaftaran & kuis terhubung Sheets',
                ],
                deliverable: 'Form online otomatis & slide profil',
            },
            {
                meeting: 'Pert. 7 - 8',
                title: 'Calendar, Meet & Proyek Akhir',
                targets: [
                    'Agenda Calendar & simulasi rapat Google Meet',
                    'Integrasi sistem administrasi digital',
                ],
                deliverable: '12 bukti karya administrasi digital',
            },
        ],
    },
    {
        id: 'iot',
        label: 'IoT (ESP32)',
        subtitle: '12 Pertemuan',
        passingScore: '20 Kompetensi IoT',
        documents: ['Sertifikat', 'Transkrip Nilai', 'Portofolio IoT'],
        topics: [
            {
                meeting: 'Tahap 1',
                title: 'ESP32 & Arduino IDE',
                targets: [
                    'Breadboard, jumper, GPIO & Arduino IDE',
                    'digitalWrite, digitalRead, analogRead & IF/ELSE',
                ],
                deliverable: 'LED Blink & lampu otomatis LDR',
            },
            {
                meeting: 'Tahap 2',
                title: 'Sensor Lingkungan',
                targets: [
                    'Sensor suhu DHT22, LDR, jarak HC-SR04 & PIR',
                    'Pembacaan & olah data Serial Monitor',
                ],
                deliverable: 'Alat monitor suhu & detektor gerak',
            },
            {
                meeting: 'Tahap 3',
                title: 'Wi-Fi, HTTP/MQTT & Cloud',
                targets: [
                    'Koneksi Wi-Fi ESP32, HTTP & MQTT',
                    'Kirim data sensor ke dashboard smartphone',
                ],
                deliverable: 'Dashboard grafik sensor real-time',
            },
            {
                meeting: 'Tahap 4',
                title: 'Smart Home & Keamanan',
                targets: [
                    'Kontrol relay lampu/perangkat via internet',
                    'Alarm buzzer PIR + dokumentasi proyek akhir',
                ],
                deliverable: 'Proyek Smart Home & alarm keamanan',
            },
        ],
    },
    {
        id: 'robotik',
        label: 'Robotik (Arduino)',
        subtitle: '12 Pertemuan',
        passingScore: 'Nilai min. 80',
        documents: ['Sertifikat', 'Transkrip Nilai', '10 Dokumentasi'],
        topics: [
            {
                meeting: 'Tahap 1',
                title: 'Elektronika & Chassis 2WD',
                targets: [
                    'Arduino Uno/Nano, motor DC & motor driver',
                    'Perakitan chassis 2WD, roda & sumber daya',
                ],
                deliverable: 'Robot mobil 2WD siap jalan',
            },
            {
                meeting: 'Tahap 2',
                title: 'Pemrograman PWM & Line Follower',
                targets: [
                    'Logika gerak maju, belok & kecepatan PWM',
                    'Kalibrasi sensor infrared lintasan hitam/putih',
                ],
                deliverable: 'Robot Line Follower uji lintasan',
            },
            {
                meeting: 'Tahap 3',
                title: 'Robot Soccer & Robot Sumo',
                targets: [
                    'Mekanisme pendorong bola & strategi tim',
                    'Sensor lawan, batas arena Dohyo & torsi',
                ],
                deliverable: 'Unit Robot Soccer & Sumo',
            },
            {
                meeting: 'Tahap 4',
                title: 'Troubleshooting & Turnamen',
                targets: [
                    'Kalibrasi performa & perbaikan kabel/sensor',
                    'Ujian teori, praktik & turnamen internal',
                ],
                deliverable: '10 dokumentasi portofolio robotik',
            },
        ],
    },
];

export const scheduleInfo = {
    period: 'Gelombang 1 Periode Januari - Februari 2027',
    requirement: 'Peserta diwajibkan mengikuti 2x pertemuan dalam 1 minggu.',
    flexibilityNote:
        'Jadwal kursus bisa fleksibel berdasarkan kesepakatan antara peserta dan pembimbing (selama tidak bentrok).',
};

export const offlineSchedules: ClassSchedule[] = [
    {
        id: 'office',
        course: 'Office',
        session1Day: 'Senin',
        session1Slots: ['09.00 - 11.00', '13.00 - 15.00', '15.30 - 17.30'],
        session2Day: 'Sabtu',
        session2Time: '07.00 - 08.30',
    },
    {
        id: 'canva',
        course: 'Canva',
        session1Day: 'Selasa',
        session1Slots: ['09.00 - 11.00', '13.00 - 15.00', '15.30 - 17.30'],
        session2Day: 'Sabtu',
        session2Time: '08.30 - 10.00',
    },
    {
        id: 'workspace',
        course: 'Google Workspace',
        session1Day: 'Rabu',
        session1Slots: ['09.00 - 11.00', '13.00 - 15.00', '15.30 - 17.30'],
        session2Day: 'Sabtu',
        session2Time: '10.00 - 11.30',
    },
    {
        id: 'robotik',
        course: 'Robotik',
        session1Day: 'Kamis',
        session1Slots: ['09.00 - 11.00', '13.00 - 15.00', '15.30 - 17.30'],
        session2Day: 'Sabtu',
        session2Time: '13.00 - 15.00',
    },
    {
        id: 'iot',
        course: 'IoT',
        session1Day: "Jum'at",
        session1Slots: ['09.00 - 11.00', '13.00 - 15.00', '15.30 - 17.30'],
        session2Day: 'Sabtu',
        session2Time: '15.30 - 17.30',
    },
];

export const facilities: FacilityItem[] = [
    { label: 'E-Modul pembelajaran setiap pertemuan', image: null },
    {
        label: 'Kartu Absen Siswa (sekaligus akses masuk cluster ke security)',
        image: '/images/benefits/kartu-peserta.jpg',
    },
    {
        label: 'Tali Lanyard Eksklusif BBP',
        image: '/images/benefits/tali-lanyard.jpg',
    },
    {
        label: 'Laporan konfirmasi kedatangan & kepulangan ke orang tua',
        image: null,
    },
    { label: 'Akun website portal materi & pengumpulan tugas', image: null },
    {
        label: 'Sertifikat, Transkrip Nilai & Portofolio Karya',
        image: '/images/benefits/sertifikat-transkrip.jpg',
    },
    {
        label: 'Free Wi-Fi, Air Mineral & Lingkungan Belajar Nyaman',
        image: null,
    },
];

export const requirements: string[] = [
    'Daftar online melalui website resmi',
    'Memiliki & membawa laptop pribadi',
    'Minimal usia 9 tahun (Kelas 4 SD ke atas)',
    'Tanda tangan Surat Pernyataan Orang Tua & Tata Tertib',
];

export const instructors: Instructor[] = [
    {
        id: 'soni-ahrofi',
        initials: 'SA',
        photo: '/images/instruktur.jpg',
        name: 'Soni Ahrofi, S.Kom., M.Pd.',
        role: 'Pimpinan Lembaga & Pembimbing',
        credential: 'NUPTK: 1248775676130193',
        focus: 'Kurikulum Terpadu & Evaluasi Kompetensi',
        resume: {
            summary:
                'Pimpinan Lembaga Berkah Bina Prestasi (BBP Academy) yang bertanggung jawab atas standar kurikulum, mutu pembelajaran, dan penandatanganan dokumen kelulusan peserta.',
            expertise: [
                'Manajemen Lembaga Kursus & Kurikulum Digital',
                'Evaluasi Kompetensi & Rubrik Penilaian Praktik',
                'Pembimbingan Office, Produktivitas & Teknologi Pendidikan',
            ],
            highlights: [
                'NUPTK Terdaftar: 1248775676130193',
                'Penandatangan resmi Sertifikat Kelulusan, Transkrip Nilai & Portofolio',
            ],
        },
    },
];

export const blogPosts: BlogPost[] = [
    {
        id: 'panduan-pendaftaran-gelombang-1',
        category: 'Pengumuman',
        title: '10 Tahap Pendaftaran dan Belajar Gelombang 1',
        date: 'Desember 2026',
        summary:
            'Alur lengkap dari pendaftaran online, kartu akses cluster, hingga ujian kompetensi.',
        content: [
            'Berkah Bina Prestasi Academy menyiapkan 10 tahapan terstruktur untuk setiap gelombang pendaftaran agar peserta dan orang tua memiliki kepastian jadwal sejak awal.',
            'Tahapan dimulai dari pendaftaran online menggunakan akun Google, dilanjutkan unggah berkas serta kelengkapan Surat Pernyataan Orang Tua dan Tata Tertib. Setelah akun peserta aktif, peserta memilih kelas dan jadwal kelas offline yang tersedia pada hari Senin sampai Sabtu.',
            'Sebelum kelas dimulai, peserta dari luar cluster menerima kartu absensi siswa yang juga berfungsi sebagai akses masuk cluster untuk ditunjukkan kepada petugas keamanan. Di akhir periode, peserta mengikuti ujian kompetensi dan menerima Sertifikat, Transkrip Nilai, serta Portofolio Hasil Karya.',
        ],
    },
    {
        id: 'tiga-dokumen-kelulusan',
        category: 'Kurikulum',
        title: '3 Dokumen Kelulusan: Sertifikat, Transkrip & Portofolio',
        date: 'Desember 2026',
        summary:
            'Peserta dengan nilai minimal 80 memperoleh tiga dokumen resmi hasil belajar.',
        content: [
            'Agar hasil belajar tidak berhenti pada teori saja, BBP Academy membekali setiap lulusan dengan tiga dokumen resmi: Sertifikat Kelulusan, Transkrip Nilai, dan Portofolio Hasil Karya.',
            'Pada kelas Microsoft Excel misalnya, peserta dinilai berdasarkan praktik pertemuan 1-4 (masing-masing bobot 10%), ujian teori (20%), ujian praktik (30%), serta sikap dan kedisiplinan (10%). Peserta juga wajib mengumpulkan minimal 10 karya portofolio, termasuk dashboard penjualan interaktif.',
            'Standar yang sama diterapkan pada kelas Word, Desain Canva (20 item checklist karya), Google Workspace (12 bukti proyek administrasi digital), IoT, dan Robotik.',
        ],
    },
    {
        id: 'keamanan-dan-laporan-orang-tua',
        category: 'Panduan',
        title: 'Keamanan Kelas & Laporan Kehadiran ke Orang Tua',
        date: 'Desember 2026',
        summary:
            'Sistem kartu akses cluster dan konfirmasi kedatangan serta kepulangan siswa.',
        content: [
            'Karena peserta kursus dibuka mulai usia 9 tahun (Kelas 4 SD ke atas), keamanan dan komunikasi dengan orang tua menjadi prioritas utama.',
            'Setiap peserta mendapatkan kartu absensi yang sekaligus dipakai sebagai kartu akses masuk cluster saat ditunjukkan kepada petugas security. Selain itu, lembaga mengirimkan laporan konfirmasi kedatangan dan kepulangan peserta kepada orang tua.',
            'Orang tua juga memiliki akses pemantauan progres pembelajaran dan riwayat pembayaran melalui portal wali murid yang terintegrasi dengan sistem.',
        ],
    },
];

export const faqs: FaqItem[] = [
    {
        id: 'faq-lokasi',
        question: 'Di mana lokasi kursus Berkah Bina Prestasi Academy?',
        answer: 'Seluruh kegiatan belajar mengajar dilaksanakan secara tatap muka (offline) di Perumahan Mutiara Gading City, Cluster Manhattan, Kecamatan Tarumajaya, Kabupaten Bekasi.',
    },
    {
        id: 'faq-usia-minimal',
        question:
            'Berapa batas usia minimal untuk mengikuti kursus di Berkah Bina Prestasi Academy?',
        answer: 'Program kursus terbuka untuk peserta mulai usia minimal 9 tahun (setara kelas 4 SD) hingga pelajar, mahasiswa, dan masyarakat umum.',
    },
    {
        id: 'faq-1',
        question: 'Bagaimana cara daftar dan login peserta?',
        answer: 'Klik tombol Daftar / Masuk di halaman portal (/login) untuk membuat akun dan memilih paket belajar.',
    },
    {
        id: 'faq-2',
        question: 'Apa syarat usia dan perlengkapan peserta?',
        answer: 'Minimal usia 9 tahun (Kelas 4 SD), wajib membawa laptop sendiri, serta menandatangani Surat Pernyataan Orang Tua dan Tata Tertib.',
    },
    {
        id: 'faq-3',
        question: 'Bagaimana sistem pembayaran & akses modul?',
        answer: 'Tersedia 2 opsi: bayar per paket atau langsung lunas. Modul belajar dan progres terbuka penuh setelah lunas.',
    },
    {
        id: 'faq-4',
        question: 'Bagaimana akses masuk bagi peserta dari luar cluster?',
        answer: 'Peserta mendapat Kartu Absen Siswa yang berfungsi sebagai kartu akses untuk ditunjukkan kepada security cluster.',
    },
    {
        id: 'faq-5',
        question: 'Apakah orang tua mendapat laporan kehadiran?',
        answer: 'Ya, lembaga mengirim laporan konfirmasi kedatangan dan kepulangan peserta kepada orang tua.',
    },
    {
        id: 'faq-sertifikat',
        question: 'Apakah peserta mendapatkan sertifikat setelah lulus kursus?',
        answer: 'Ya. Setiap peserta yang menyelesaikan modul pembelajaran dan proyek akhir akan mendapatkan sertifikat resmi beserta transkrip nilai dari Berkah Bina Prestasi Academy.',
    },
    {
        id: 'faq-6',
        question: 'Apa garansi dan standar kelulusannya?',
        answer: 'Garansi dibimbing sampai bisa. Lulus predikat Kompeten dengan nilai akhir minimal 80.',
    },
];

export const helpdesk = {
    hours: 'Senin - Sabtu, 07.30 - 17.30 WIB',
    phoneDisplay: '0812 8592 3969',
    whatsappUrl: 'https://wa.me/6281285923969',
    email: 'info.bbpac@gmail.com',
    instagramHandle: '@bbp.academy',
    instagramUrl: 'https://instagram.com/bbp.academy',
    websites: ['bbpac.com', 'bbp.ac.id'],
    address:
        'Perumahan Mutiara Gading City, Cluster Manhattan, Blok M 10 No 19, Desa Setia Asih, Kecamatan Tarumajaya, Kabupaten Bekasi, Jawa Barat, Kode Pos : 17215',
};
