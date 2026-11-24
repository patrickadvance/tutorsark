<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Button } from '@/components/ui/button';
import {
    Carousel,
    CarouselContent,
    CarouselItem,
} from '@/components/ui/carousel';
import Autoplay from 'embla-carousel-autoplay';
import { Head} from '@inertiajs/vue3';
import { useEchoPublic } from '@laravel/echo-vue';
import { toast } from 'vue-sonner';
import {
    Banknote,
    BarChart3,
    BedDouble,
    BookCopy,
    BookOpen,
    Briefcase,
    Bus,
    Calendar,
    CheckCircle2,
    ClipboardList,
    Cog,
    CreditCard,
    FileText,
    GraduationCap,
    IdCard,
    KeyRound,
    LayoutGrid,
    Library,
    Lock,
    Megaphone,
    MessageSquare,
    Monitor,
    Server,
    Settings2,
    ShieldCheck,
    TrendingUp,
    Truck,
    Users,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import PlanCards from '@/components/PlanCards.vue';
import type { Plan } from '@/types';

defineOptions({ layout: MarketingLayout });

defineProps<{
    canRegister?: boolean;
    plans: Plan[];
}>();

type PlanTier = 'Basic' | 'Scholar' | 'Prestige';

interface PlatformFeature {
    icon: any;
    title: string;
    description: string;
    tier: PlanTier;
    highlights: string[];
}

const features = [
    {
        tier: 'Basic',
        icon: GraduationCap,
        title: 'Student Management',
        description:
            'Keep complete profiles for every student, covering enrollment records, class assignments, parent contacts, and academic history across sessions.',
        highlights: [
            'Enrollment records & academic history',
            'Parent and guardian contact details',
            'Class and arm assignment tracking',
        ],
    },
    {
        tier: 'Basic',
        icon: Users,
        title: 'Staff Management',
        description:
            'Track staff records, roles, and assigned subjects. Every teacher gets a dedicated portal to manage their classes and record assessments.',
        highlights: [
            'Staff profiles & employment records',
            'Role and subject assignments',
            'Dedicated teacher portals',
        ],
    },
    {
        tier: 'Basic',
        icon: CreditCard,
        title: 'Fees Management',
        description:
            'Configure session and term fees, generate invoices, record payments, and issue receipts. Real-time dashboards show collection status at a glance.',
        highlights: [
            'Session and term fee configuration',
            'Invoice generation & receipts',
            'Real-time collection dashboards',
        ],
    },
    {
        tier: 'Basic',
        icon: BarChart3,
        title: 'Finance Management',
        description:
            'Track payment records, transaction history, and finance-side confirmations tied to your school billing operations.',
        highlights: [
            'Full transaction history',
            'Finance-side payment confirmations',
            'Billing reports & summaries',
        ],
    },
    {
        tier: 'Basic',
        icon: BarChart3,
        title: 'Results & Broadsheet',
        description:
            'Score continuous assessments and exams, then produce broadsheets showing grade remarks, class positions, and cumulative averages for each student.',
        highlights: [
            'CA and exam score entry',
            'Auto-generated broadsheets',
            'Class positions & cumulative averages',
        ],
    },
    {
        tier: 'Basic',
        icon: CheckCircle2,
        title: 'Attendance Tracking',
        description:
            'Record daily student and staff attendance by class. Absence summaries and term-level reports are always a click away.',
        highlights: [
            'Daily student & staff attendance',
            'Absence summaries by class',
            'Term-level attendance reports',
        ],
    },
    {
        tier: 'Basic',
        icon: LayoutGrid,
        title: 'Class Management',
        description:
            'Organise your school into arms and streams. Assign class teachers, group students by arm, and manage promotions and roll-overs between academic sessions.',
        highlights: [
            'Arms and streams organisation',
            'Class teacher assignment',
            'Promotion & roll-over workflows',
        ],
    },
    {
        tier: 'Basic',
        icon: BookOpen,
        title: 'Subject Management',
        description:
            'Define subjects across all levels and map them to the appropriate classes. Assign subject teachers and track curriculum delivery per class arm.',
        highlights: [
            'Subject-to-class mapping',
            'Subject teacher assignment',
            'Curriculum delivery tracking',
        ],
    },
    {
        tier: 'Basic',
        icon: Settings2,
        title: 'Session & Term Management',
        description:
            'Create academic sessions and terms, configure term dates, and control the active session across the platform. Student promotion workflows are built in.',
        highlights: [
            'Session and term creation',
            'Active session control',
            'Built-in promotion workflows',
        ],
    },
    {
        tier: 'Basic',
        icon: Users,
        title: 'User Management',
        description:
            'Create and manage platform accounts for admins, teachers, students, and parents. Covers account activation, profile updates, and password resets.',
        highlights: [
            'Accounts for every user type',
            'Account activation & profile updates',
            'Password reset handling',
        ],
    },
    {
        tier: 'Basic',
        icon: ShieldCheck,
        title: 'Authorization Management',
        description:
            'Define roles and control what each user type can access. Grant or restrict permissions at a granular level across every module in the platform.',
        highlights: [
            'Custom roles & permissions',
            'Granular module-level access',
            'Per-user-type restrictions',
        ],
    },
    {
        tier: 'Basic',
        icon: Cog,
        title: 'School Configuration',
        description:
            'Configure the school profile, branding, academic preferences, and system-wide settings. Every option is adjustable to suit how your institution runs.',
        highlights: [
            'School profile & branding',
            'Academic preferences',
            'System-wide settings',
        ],
    },
    {
        tier: 'Basic',
        icon: Megaphone,
        title: 'Announcement Management',
        description:
            'Publish school-wide announcements and push updates to the right audience through in-app and email notifications.',
        highlights: [
            'School-wide announcements',
            'Targeted audiences',
            'In-app and email delivery',
        ],
    },
    {
        tier: 'Basic',
        icon: IdCard,
        title: 'ID Card Generation',
        description:
            'Design branded student and staff ID cards with school logos and photos, then generate print-ready exports directly from the platform.',
        highlights: [
            'Branded card designs',
            'Student & staff photos',
            'Print-ready exports',
        ],
    },
    {
        tier: 'Scholar',
        icon: Calendar,
        title: 'Timetable Management',
        description:
            'Build weekly class timetables, assign periods to subjects and teachers, and catch scheduling conflicts before anything goes live.',
        highlights: [
            'Weekly class timetables',
            'Period, subject & teacher assignment',
            'Automatic conflict detection',
        ],
    },
    {
        tier: 'Scholar',
        icon: ClipboardList,
        title: 'Admission Management',
        description:
            'Manage the full admission pipeline from application to enrolment, with status tracking, applicant communication, and shortlisting tools.',
        highlights: [
            'Application-to-enrolment pipeline',
            'Applicant status tracking',
            'Communication & shortlisting tools',
        ],
    },
    {
        tier: 'Scholar',
        icon: FileText,
        title: 'Form Builder',
        description:
            'Build custom forms for surveys, applications, and school processes. Just add your fields, set the rules, and publish.',
        highlights: [
            'Drag-and-drop field builder',
            'Surveys & application forms',
            'Validation rules & instant publishing',
        ],
    },
    {
        tier: 'Prestige',
        icon: FileText,
        title: 'Document Management',
        description:
            'Upload, organise, and share school documents such as policies, circulars, and certificates, with access controlled by user role.',
        highlights: [
            'Policy, circular & certificate uploads',
            'Role-based access control',
            'Organised, searchable document library',
        ],
    },
    {
        tier: 'Prestige',
        icon: Truck,
        title: 'Transport Management',
        description:
            'Manage routes, vehicles, driver profiles, trip schedules, and transport enrollments from one workflow.',
        highlights: [
            'Routes & vehicle management',
            'Driver profiles & trip schedules',
            'Student transport enrollments',
        ],
    },
    {
        tier: 'Prestige',
        icon: Library,
        title: 'Library Management',
        description:
            'Track books, copies, members, reservations, and loan returns with complete lending visibility.',
        highlights: [
            'Book & copy inventory tracking',
            'Member registrations',
            'Loan, reservation & return management',
        ],
    },
    {
        tier: 'Prestige',
        icon: BedDouble,
        title: 'Hostel Management',
        description:
            'Manage hostels and rooms, allocate boarders by session and term, and track bed capacity and check-in/check-out history.',
        highlights: [
            'Hostel & room capacity tracking',
            'Session and term-based allocations',
            'Check-in & check-out history',
        ],
    },
] as PlatformFeature[];

const tierOrder: PlanTier[] = ['Basic', 'Scholar', 'Prestige'];

const groupedFeatures = computed(() =>
    tierOrder.map((tier) => ({
        tier,
        items: features.filter((feature) => feature.tier === tier),
    })),
);

const selectedFeature = ref<PlatformFeature>(features[0]);

let featureAutoplayTimer: ReturnType<typeof setInterval> | undefined;

function startFeatureAutoplay() {
    clearInterval(featureAutoplayTimer);
    featureAutoplayTimer = setInterval(() => {
        const currentIndex = features.findIndex((feature) => feature.title === selectedFeature.value.title);
        selectedFeature.value = features[(currentIndex + 1) % features.length];
    }, 10000);
}

function selectFeature(feature: PlatformFeature) {
    selectedFeature.value = feature;
    startFeatureAutoplay();
}

const mobileFeatureButtonRefs = new Map<string, HTMLElement>();
const desktopFeatureButtonRefs = new Map<string, HTMLElement>();

function makeFeatureButtonRefSetter(refs: Map<string, HTMLElement>) {
    return (title: string, el: unknown) => {
        const element = (el as { $el?: HTMLElement })?.$el ?? (el as HTMLElement | null);
        if (element) {
            refs.set(title, element);
        } else {
            refs.delete(title);
        }
    };
}

const setMobileFeatureButtonRef = makeFeatureButtonRefSetter(mobileFeatureButtonRefs);
const setDesktopFeatureButtonRef = makeFeatureButtonRefSetter(desktopFeatureButtonRefs);

const featuresSectionRef = ref<HTMLElement | null>(null);
const isFeaturesSectionVisible = ref(false);
let featuresSectionObserver: IntersectionObserver | undefined;

watch(selectedFeature, (feature) => {
    // Only steer the active button into view while the modules section is on screen,
    // otherwise autoplay/clicks would yank the whole page back to this section.
    if (!isFeaturesSectionVisible.value) return;

    mobileFeatureButtonRefs.get(feature.title)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    desktopFeatureButtonRefs.get(feature.title)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
});

const tierPillClass: Record<PlanTier, string> = {
    Basic: 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-900/40 dark:text-slate-300',
    Scholar: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300',
    Prestige: 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-800 dark:bg-violet-900/30 dark:text-violet-300',
};

const tierAccentClass: Record<PlanTier, string> = {
    Basic: 'bg-slate-600 dark:bg-slate-600',
    Scholar: 'bg-emerald-600 dark:bg-emerald-600',
    Prestige: 'bg-violet-600 dark:bg-violet-600',
};

const tierActiveRowClass: Record<PlanTier, string> = {
    Basic: 'bg-slate-100 dark:bg-slate-800/60',
    Scholar: 'bg-emerald-50 dark:bg-emerald-900/30',
    Prestige: 'bg-violet-50 dark:bg-violet-900/30',
};

const tierTextClass: Record<PlanTier, string> = {
    Basic: 'text-slate-600 dark:text-slate-300',
    Scholar: 'text-emerald-600 dark:text-emerald-400',
    Prestige: 'text-violet-600 dark:text-violet-400',
};

const securityPoints = [
    {
        icon: ShieldCheck,
        title: 'Multi-Tenant Isolation',
        description:
            'TutorsArk runs on a strict multi-tenant architecture. Every school operates in its own isolated namespace, keeping data, settings, and user accounts completely separate from other institutions.',
    },
    {
        icon: KeyRound,
        title: 'Role-Based Access Control',
        description:
            'Every account belongs to a defined role: Admin, Head Teacher, Teacher, Pupil, or Parent. Permissions are enforced at every level so each user only sees what is relevant to them.',
    },
    {
        icon: Lock,
        title: 'Encrypted in Transit & at Rest',
        description:
            'All traffic runs over HTTPS/TLS. Sensitive fields are encrypted at rest and passwords are hashed using industry-standard algorithms. Nothing sensitive is ever stored in plain text.',
    },
    {
        icon: Server,
        title: 'Automated Backups',
        description:
            'Scheduled backups and recovery workflows run in the background to keep school data safe and recoverable.',
    },
];

const portals = [
    {
        icon: Monitor,
        title: 'Admin Portal',
        description: 'Manage school configuration, users, sessions, fees, results, and reports from a single dashboard.',
        accent: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400',
    },
    {
        icon: Banknote,
        title: 'Finance Portal',
        description: 'Bursars manage fee structures, generate invoices, record payments, and monitor financial operations.',
        accent: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
    },
    {
        icon: Briefcase,
        title: 'Staff Portal',
        description: 'Operational staff handle attendance, documents, announcements, and daily administrative tasks.',
        accent: 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
    },
    {
        icon: GraduationCap,
        title: 'Teacher Portal',
        description: 'Teachers manage their class lists, record results, mark attendance, and view their assigned timetables.',
        accent: 'bg-blue-100 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400',
    },
    {
        icon: Bus,
        title: 'Transport Portal',
        description: 'Drivers manage routes, vehicles, schedules, and trip records for school transportation.',
        accent: 'bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
    },
    {
        icon: BookCopy,
        title: 'Library Portal',
        description: 'Librarians manage books, member registrations, loan tracking, and reservation queues.',
        accent: 'bg-violet-100 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400',
    },
    {
        icon: BookOpen,
        title: 'Student Portal',
        description: 'Students can view their results, fee status, attendance record, timetable, and school notices.',
        accent: 'bg-teal-100 text-teal-600 dark:bg-teal-500/15 dark:text-teal-400',
    },
    {
        icon: Users,
        title: 'Guardian Portal',
        description: 'Parents and guardians monitor their ward\'s academic progress, attendance, fees, and transport.',
        accent: 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400',
    },
];

const highlights = [
    { label: 'Modules Available', value: '20+', icon: LayoutGrid },
    { label: 'School Workspaces', value: 'Isolated', icon: ShieldCheck },
    { label: 'Support Access', value: 'In-App + Email', icon: MessageSquare },
    { label: 'Free Trial', value: '14 Days', icon: TrendingUp },
];

const isVisible = ref(false);

// ─── Theme detection ────────────────────────────────────────────────────────
const { appearance } = useAppearance();
const systemPrefersDark = ref(false);

const isDark = computed(() => {
    if (appearance.value === 'dark') return true;
    if (appearance.value === 'light') return false;
    return systemPrefersDark.value;
});

// ─── Hero images — swap paths to your actual light / dark screenshots ────
const heroDarkImage  = '/storage/images/app-dashboard-light.png';
const heroLightImage = '/storage/images/app-dashboard-dark.png';
const heroImage = computed(() => (isDark.value ? heroDarkImage : heroLightImage));

const scrollToFeatures = () => {
    document.getElementById('features')?.scrollIntoView({ behavior: 'smooth' });
};

onMounted(() => {
    isVisible.value = true;
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    systemPrefersDark.value = mq.matches;
    mq.addEventListener('change', (e) => { systemPrefersDark.value = e.matches; });
    startFeatureAutoplay();

    if (featuresSectionRef.value) {
        featuresSectionObserver = new IntersectionObserver(
            ([entry]) => { isFeaturesSectionVisible.value = entry.isIntersecting; },
            { threshold: 0.4 },
        );
        featuresSectionObserver.observe(featuresSectionRef.value);
    }
});

onUnmounted(() => {
    clearInterval(featureAutoplayTimer);
    featuresSectionObserver?.disconnect();
});

useEchoPublic('tutorsark', 'SchoolRegistered', (event: any) => {
    toast.success('New School Registered! 🎉', {
        description: `${event.school.name} just joined TutorsArk`,
        duration: 5000,
    });
});
</script>

<template>
    <Head title="TutorsArk: School Management for Nigerian Schools">
        <meta
            name="description"
            content="TutorsArk is a school management platform built for Nigerian institutions, covering fees, results, attendance, staff management, and more."
        />
    </Head>

    <!-- Hero -->
        <section class="relative overflow-hidden bg-neutral-50 py-20 md:py-32 dark:bg-neutral-950">
            <!-- Dot-grid pattern — dark mode: white dots; light mode: dark dots -->
            <div
                class="absolute inset-0 pointer-events-none opacity-[0.06] dark:hidden"
                style="background-image: radial-gradient(circle, #000000 1px, transparent 1px); background-size: 32px 32px;"
            ></div>
            <div
                class="absolute inset-0 pointer-events-none hidden opacity-[0.15] dark:block"
                style="background-image: radial-gradient(circle, #ffffff 1px, transparent 1px); background-size: 32px 32px;"
            ></div>
            <!-- Colour blobs -->
            <div class="absolute -top-32 -left-32 h-96 w-96 rounded-full bg-emerald-400 opacity-20 blur-3xl dark:bg-emerald-500"></div>
            <div class="absolute -right-32 -bottom-20 h-120 w-120 rounded-full bg-primary opacity-10 blur-3xl dark:opacity-15"></div>

            <div class="container relative mx-auto px-4">
                <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                    <!-- Left: copy -->
                    <div>
                        <div
                            class="mb-6 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-medium text-emerald-600 backdrop-blur dark:text-emerald-400"
                            :class="{ 'animate-in duration-500 fade-in slide-in-from-bottom-3': isVisible }"
                        >
                            <TrendingUp class="h-4 w-4" />
                            <span>Built for Nigerian Schools</span>
                        </div>

                        <h1
                            class="mb-6 text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl md:text-6xl dark:text-white"
                            :class="{ 'animate-in delay-100 duration-700 fade-in slide-in-from-bottom-4': isVisible }"
                        >
                            Run Your School with
                            <span class="bg-linear-to-r from-emerald-500 to-emerald-700 bg-clip-text text-transparent dark:from-emerald-400 dark:to-emerald-600">
                                Confidence
                            </span>
                        </h1>

                        <p
                            class="mb-8 max-w-xl text-lg leading-relaxed text-neutral-600 sm:text-xl dark:text-neutral-300"
                            :class="{ 'animate-in delay-200 duration-700 fade-in slide-in-from-bottom-5': isVisible }"
                        >
                            School management built for Nigerian institutions.
                            Fees, results, attendance, staff, and everything in between.
                        </p>

                        <div
                            class="flex flex-wrap gap-4"
                            :class="{ 'animate-in delay-300 duration-700 fade-in slide-in-from-bottom-6': isVisible }"
                        >
                            <a href="/register">
                                <Button
                                    size="lg"
                                    class="bg-emerald-600 px-8 text-base text-white shadow-lg hover:bg-emerald-700"
                                >
                                    Start Free Trial →
                                </Button>
                            </a>
                            <Button
                                variant="outline"
                                size="lg"
                                class="border-neutral-300 bg-transparent px-8 text-base text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900 dark:border-neutral-500 dark:text-white dark:hover:bg-white/10 dark:hover:text-white"
                                @click="scrollToFeatures"
                            >
                                Explore Features
                                </Button>
                        </div>

                        <div
                            class="mt-8 flex flex-wrap gap-6 text-sm text-neutral-500 dark:text-neutral-400"
                            :class="{ 'animate-in delay-500 duration-700 fade-in': isVisible }"
                        >
                            <div class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                <span>Dedicated school subdomain</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                <span>Full data isolation</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                <span>14-day free trial</span>
                            </div>
                        </div>
                    </div>

                    <!-- Hero image — switches between light and dark screenshot -->
                    <div
                        class="relative"
                        :class="{ 'animate-in delay-200 duration-700 fade-in slide-in-from-bottom-4 lg:slide-in-from-right-8': isVisible }"
                    >
                        <div class="absolute -inset-3 rounded-2xl bg-linear-to-br from-emerald-500/10 to-primary/10 blur-xl dark:from-emerald-500/20 dark:to-primary/20"></div>
                        <img
                            :src="heroImage"
                            alt="TutorsArk school management dashboard"
                            class="relative w-full rounded-2xl shadow-2xl ring-1 ring-neutral-200 object-cover dark:ring-white/10"
                            loading="eager"
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- Platform Highlights -->
        <section class="border-y border-neutral-100 bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900">
            <div class="grid grid-cols-2 gap-px bg-neutral-200 dark:bg-neutral-800 md:grid-cols-4">
                <div
                    v-for="highlight in highlights"
                    :key="highlight.label"
                    class="group flex flex-col items-center bg-neutral-50 px-6 py-10 text-center transition-colors hover:bg-white dark:bg-neutral-900 dark:hover:bg-neutral-800/60"
                >
                    <div class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 ring-1 ring-emerald-200 transition-colors group-hover:bg-emerald-200 dark:bg-emerald-500/10 dark:ring-emerald-500/20 dark:group-hover:bg-emerald-500/20">
                        <component :is="highlight.icon" class="h-6 w-6 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div class="mb-1 text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white md:text-4xl">
                        {{ highlight.value }}
                    </div>
                    <div class="text-xs font-semibold uppercase tracking-widest text-neutral-400 dark:text-neutral-500">
                        {{ highlight.label }}
                    </div>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section id="features" ref="featuresSectionRef" class="scroll-mt-16 py-20 md:py-28">
            <div class="container mx-auto px-4">
                <div class="mb-10 text-center">
                    <div class="mb-4 inline-block rounded-full bg-emerald-50 px-4 py-1.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                        Platform Modules
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl md:text-5xl">
                        Built For Every Part of Your School
                    </h2>
                    <p class="mx-auto max-w-3xl text-lg text-muted-foreground">
                        Pick a plan tier to see what's included. Higher tiers build on the one before, adding more modules to run your school.
                    </p>
                </div>

                <div class="mb-8 flex flex-wrap items-center justify-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wider" :class="tierPillClass.Basic">
                        <span class="h-1.5 w-1.5 rounded-full" :class="tierAccentClass.Basic" />Basic
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wider" :class="tierPillClass.Scholar">
                        <span class="h-1.5 w-1.5 rounded-full" :class="tierAccentClass.Scholar" />Scholar
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wider" :class="tierPillClass.Prestige">
                        <span class="h-1.5 w-1.5 rounded-full" :class="tierAccentClass.Prestige" />Prestige
                    </span>
                </div>

                <div class="mx-auto grid max-w-5xl overflow-hidden rounded-2xl border border-neutral-200 bg-white/90 shadow-sm md:grid-cols-[300px_1fr] dark:border-neutral-800 dark:bg-neutral-900/70">
                    <!-- Module list -->
                    <nav class="min-w-0 border-b border-neutral-200 md:max-h-136 md:overflow-y-auto md:border-b-0 md:border-r dark:border-neutral-800">
                        <!-- Mobile: horizontal scrolling chips -->
                        <div class="flex gap-2 overflow-x-auto p-3 [&::-webkit-scrollbar]:hidden md:hidden">
                            <button
                                v-for="feature in features"
                                :key="feature.title"
                                :ref="(el) => setMobileFeatureButtonRef(feature.title, el)"
                                type="button"
                                class="relative flex shrink-0 flex-col items-center gap-1.5 rounded-xl px-3 py-2.5 text-center transition-colors"
                                :class="selectedFeature.title === feature.title
                                    ? [tierActiveRowClass[feature.tier], 'font-semibold']
                                    : 'text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-neutral-800/60'"
                                @click="selectFeature(feature)"
                            >
                                <span class="absolute top-1.5 right-1.5 h-1.5 w-1.5 rounded-full" :class="tierAccentClass[feature.tier]" />
                                <component
                                    :is="feature.icon"
                                    class="h-5 w-5 shrink-0"
                                    :class="selectedFeature.title === feature.title ? tierTextClass[feature.tier] : 'text-neutral-400 dark:text-neutral-500'"
                                />
                                <span class="w-20 truncate text-[11px] leading-tight">{{ feature.title }}</span>
                            </button>
                        </div>

                        <!-- Desktop: grouped vertical list -->
                        <div class="hidden space-y-4 p-3 md:block">
                            <div v-for="group in groupedFeatures" :key="group.tier">
                                <div class="px-3 pt-2 pb-1.5 text-[11px] font-semibold uppercase tracking-widest text-neutral-400 dark:text-neutral-500">
                                    {{ group.tier }}
                                </div>
                                <button
                                    v-for="feature in group.items"
                                    :key="feature.title"
                                    :ref="(el) => setDesktopFeatureButtonRef(feature.title, el)"
                                    type="button"
                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm transition-colors"
                                    :class="selectedFeature.title === feature.title
                                        ? [tierActiveRowClass[feature.tier], 'font-semibold']
                                        : 'text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-neutral-800/60'"
                                    @click="selectFeature(feature)"
                                >
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="tierAccentClass[feature.tier]" />
                                    <component
                                        :is="feature.icon"
                                        class="h-4 w-4 shrink-0"
                                        :class="selectedFeature.title === feature.title ? tierTextClass[feature.tier] : 'text-neutral-400 dark:text-neutral-500'"
                                    />
                                    <span class="truncate">{{ feature.title }}</span>
                                </button>
                            </div>
                        </div>
                    </nav>

                    <!-- Module detail -->
                    <div class="flex flex-col justify-center p-6 sm:p-8 md:p-12">
                        <Transition mode="out-in" enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 translate-y-1" enter-to-class="opacity-100 translate-y-0">
                            <div :key="selectedFeature.title">
                                <div class="mb-5 flex items-center gap-4">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-white sm:h-14 sm:w-14" :class="tierAccentClass[selectedFeature.tier]">
                                        <component :is="selectedFeature.icon" class="h-5 w-5 sm:h-6 sm:w-6" />
                                    </div>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold uppercase tracking-wider" :class="tierPillClass[selectedFeature.tier]">
                                        {{ selectedFeature.tier }} Plan
                                    </span>
                                </div>
                                <h3 class="mb-3 text-xl font-bold sm:text-2xl md:text-3xl">{{ selectedFeature.title }}</h3>
                                <p class="max-w-xl text-sm leading-relaxed text-muted-foreground sm:text-base">{{ selectedFeature.description }}</p>
                                <ul class="mt-5 space-y-2.5">
                                    <li
                                        v-for="point in selectedFeature.highlights"
                                        :key="point"
                                        class="flex items-start gap-2 text-sm text-neutral-700 dark:text-neutral-300"
                                    >
                                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" :class="tierTextClass[selectedFeature.tier]" />
                                        {{ point }}
                                    </li>
                                </ul>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>
        </section>

        <!-- Security & Architecture -->
        <section class="relative overflow-hidden bg-neutral-50 py-20 md:py-28 dark:bg-neutral-950">
            <!-- Dot pattern — dark dots on light, white dots on dark -->
            <div
                class="absolute inset-0 pointer-events-none opacity-[0.06] dark:hidden"
                style="background-image: radial-gradient(circle, #000000 1px, transparent 1px); background-size: 24px 24px;"
            ></div>
            <div
                class="absolute inset-0 pointer-events-none hidden opacity-[0.10] dark:block"
                style="background-image: radial-gradient(circle, #ffffff 1px, transparent 1px); background-size: 24px 24px;"
            ></div>
            <!-- Colour blobs -->
            <div class="absolute -top-24 -left-24 h-80 w-80 rounded-full bg-emerald-300 opacity-20 blur-3xl dark:bg-emerald-500 dark:opacity-15"></div>
            <div class="absolute -right-24 -bottom-24 h-80 w-80 rounded-full bg-primary opacity-10 blur-3xl dark:opacity-15"></div>

            <div class="container relative mx-auto px-4">
                <div class="mx-auto max-w-5xl">
                    <div class="mb-12 text-center">
                        <div class="mb-4 inline-block rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                            Security & Architecture
                        </div>
                        <h2 class="mb-4 text-3xl font-bold text-neutral-900 sm:text-4xl dark:text-white">
                            Security Built In, Not Bolted On
                        </h2>
                        <p class="mx-auto max-w-2xl text-lg text-neutral-600 dark:text-neutral-300">
                            TutorsArk is built on a strict multi-tenant architecture. Every school
                            runs in a fully isolated environment, separated at the infrastructure level.
                        </p>
                    </div>

                    <!-- Security cards -->
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div
                            v-for="point in securityPoints"
                            :key="point.title"
                            class="group flex gap-4 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-colors hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-white/10 dark:bg-white/5 dark:hover:border-emerald-500/40 dark:hover:bg-white/8"
                        >
                            <div class="shrink-0">
                                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-100 transition-colors group-hover:bg-emerald-200 dark:bg-emerald-500/15 dark:group-hover:bg-emerald-500/25">
                                    <component :is="point.icon" class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                            </div>
                            <div>
                                <div class="mb-1.5 font-semibold text-neutral-900 dark:text-white">{{ point.title }}</div>
                                <div class="text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">{{ point.description }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Subdomain illustration -->
                    <div class="mt-8 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm sm:p-6 dark:border-white/10 dark:bg-white/5">
                        <div class="mb-2 text-sm font-medium text-neutral-500 dark:text-neutral-300">Your school's private workspace</div>
                        <div class="flex flex-wrap items-center gap-1 font-mono text-lg text-neutral-900 sm:text-xl dark:text-white">
                            <span class="text-neutral-400 dark:text-neutral-300">https://</span>
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">yourschool</span>
                            <span class="text-neutral-400 dark:text-neutral-300">.tutorsark.com</span>
                        </div>
                        <p class="mt-3 text-sm text-neutral-500 dark:text-neutral-300">
                            Every school runs on its own subdomain. Data, settings, and user accounts
                            are fully isolated with no overlap between institutions.
                        </p>
                    </div>

                    <!-- Portal types -->
                    <div class="mt-8">
                        <div class="mb-5 text-center">
                            <div class="inline-block rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                                Built-in Portals
                            </div>
                            <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-300">One platform, with a dedicated portal for every role in your school</p>
                        </div>
                        <Carousel
                            :opts="{ align: 'start', loop: true }"
                            :plugins="[Autoplay({ delay: 4000, stopOnMouseEnter: true, stopOnInteraction: false })]"
                            class="px-4 sm:px-8"
                        >
                            <CarouselContent class="-ml-4 items-stretch">
                                <CarouselItem
                                    v-for="portal in portals"
                                    :key="portal.title"
                                    class="pl-4 basis-full sm:basis-1/2 lg:basis-1/3"
                                >
                                    <div class="flex h-full flex-col rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-white/5">
                                        <div class="mb-4 flex h-12 w-12 shrink-0 items-center justify-center rounded-full" :class="portal.accent">
                                            <component :is="portal.icon" class="h-6 w-6" />
                                        </div>
                                        <div class="mb-2 text-base font-semibold text-neutral-900 dark:text-white">{{ portal.title }}</div>
                                        <p class="text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">{{ portal.description }}</p>
                                    </div>
                                </CarouselItem>
                            </CarouselContent>
                        </Carousel>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pricing Plans -->
        <section class="relative overflow-hidden py-20 md:py-28">
            <!-- Light grid pattern background -->
            <div class="absolute inset-0 bg-neutral-50 dark:bg-neutral-900"></div>
            <div
                class="absolute inset-0 opacity-[0.5] dark:opacity-[0.15]"
                style="background-image: linear-gradient(#e5e7eb 1px, transparent 1px), linear-gradient(to right, #e5e7eb 1px, transparent 1px); background-size: 40px 40px;"
            ></div>
            <!-- Soft emerald glow in corner -->
            <div class="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-200 opacity-40 blur-3xl dark:bg-emerald-500 dark:opacity-10"></div>
            <div class="absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-emerald-100 opacity-60 blur-3xl dark:bg-emerald-500 dark:opacity-5"></div>

            <div class="container relative mx-auto px-4">
                <div class="mb-14 text-center">
                    <div class="mb-4 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        Simple Pricing
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl">
                        Clear, Honest Pricing
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-neutral-500 dark:text-neutral-400">
                        Monthly, termly, or annual subscriptions. No setup fees, no per-arm charges,
                        no hidden extras. Start with a 14-day free trial.
                    </p>
                </div>

                <PlanCards :plans="plans" />
            </div>
        </section>

        <!-- CTA -->
        <section class="relative overflow-hidden py-20 md:py-28">
            <div class="absolute inset-0 bg-linear-to-br from-emerald-50 via-white to-primary/5 dark:from-emerald-950/40 dark:via-neutral-950 dark:to-primary/10"></div>
            <div
                class="absolute inset-0 opacity-[0.05]"
                style="background-image: radial-gradient(circle, #10b981 1px, transparent 1px); background-size: 28px 28px;"
            ></div>

            <div class="container relative mx-auto px-4 text-center">
                <div class="mx-auto max-w-2xl">
                    <div class="mb-4 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                        Get Started
                    </div>
                    <h2 class="mb-4 text-4xl font-bold sm:text-5xl">
                        Ready to Modernise<br />Your School?
                    </h2>
                    <p class="mb-8 text-lg text-muted-foreground">
                        Register your school in minutes, choose your plan, and explore
                        every feature free for 14 days. No payment required to get started.
                    </p>
                    <div class="flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <a href="/register">
                            <Button
                                size="lg"
                                class="bg-emerald-600 px-10 text-base text-white shadow-lg hover:bg-emerald-700"
                            >
                                Start Free Trial →
                            </Button>
                        </a>
                        <a href="/pricing">
                            <Button variant="outline" size="lg" class="px-10 text-base">
                                View Pricing
                            </Button>
                        </a>
                    </div>
                </div>
            </div>
        </section>

</template>
