<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Head} from '@inertiajs/vue3';
import { useEchoPublic } from '@laravel/echo-vue';
import { toast } from 'vue-sonner';
import {
    BarChart3,
    BookOpen,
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
    Lock,
    MessageSquare,
    Monitor,
    Server,
    Settings2,
    ShieldCheck,
    TrendingUp,
    Users,
    Zap,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import PricingCalculator from '@/components/PricingCalculator.vue';

defineOptions({ layout: MarketingLayout });

defineProps<{
    canRegister?: boolean;
}>();

const features = [
    {
        icon: GraduationCap,
        title: 'Student Management',
        description:
            'Keep complete profiles for every student, covering enrollment records, class assignments, parent contacts, and academic history across sessions.',
        badge: null,
    },
    {
        icon: Users,
        title: 'Staff Management',
        description:
            'Track staff records, roles, and assigned subjects. Every teacher gets a dedicated portal to manage their classes and record assessments.',
        badge: null,
    },
    {
        icon: CreditCard,
        title: 'Fees Management',
        description:
            'Configure session and term fees, generate invoices, record payments, and issue receipts. Real-time dashboards show collection status at a glance.',
        badge: null,
    },
    {
        icon: BarChart3,
        title: 'Results & Broadsheet',
        description:
            'Score continuous assessments and exams, then produce broadsheets showing grade remarks, class positions, and cumulative averages for each student.',
        badge: null,
    },
    {
        icon: CheckCircle2,
        title: 'Attendance Tracking',
        description:
            'Record daily student and staff attendance by class. Absence summaries and term-level reports are always a click away.',
        badge: null,
    },
    {
        icon: LayoutGrid,
        title: 'Class Management',
        description:
            'Organise your school into arms and streams. Assign class teachers, group students by arm, and manage promotions and roll-overs between academic sessions.',
        badge: null,
    },
    {
        icon: BookOpen,
        title: 'Subject Management',
        description:
            'Define subjects across all levels and map them to the appropriate classes. Assign subject teachers and track curriculum delivery per class arm.',
        badge: null,
    },
    {
        icon: Settings2,
        title: 'Session & Term Management',
        description:
            'Create academic sessions and terms, configure term dates, and control the active session across the platform. Student promotion workflows are built in.',
        badge: null,
    },
    {
        icon: Users,
        title: 'User Management',
        description:
            'Create and manage platform accounts for admins, teachers, students, and parents. Covers account activation, profile updates, and password resets.',
        badge: null,
    },
    {
        icon: ShieldCheck,
        title: 'Authorization Management',
        description:
            'Define roles and control what each user type can access. Grant or restrict permissions at a granular level across every module in the platform.',
        badge: null,
    },
    {
        icon: Cog,
        title: 'School Configuration',
        description:
            'Configure the school profile, branding, academic preferences, and system-wide settings. Every option is adjustable to suit how your institution runs.',
        badge: null,
    },
    {
        icon: Calendar,
        title: 'Timetable Management',
        description:
            'Build weekly class timetables, assign periods to subjects and teachers, and catch scheduling conflicts before anything goes live.',
        badge: 'Prestige',
    },
    {
        icon: ClipboardList,
        title: 'Admission Management',
        description:
            'Manage the full admission pipeline from application to enrolment, with status tracking, applicant communication, and shortlisting tools.',
        badge: 'Prestige',
    },
    {
        icon: FileText,
        title: 'Form Builder',
        description:
            'Build custom forms for surveys, applications, and school processes. Just add your fields, set the rules, and publish.',
        badge: 'Prestige',
    },
    {
        icon: IdCard,
        title: 'ID Card Generation',
        description:
            'Design branded student and staff ID cards with school logos and photos, then generate print-ready exports directly from the platform.',
        badge: 'Prestige',
    },
    {
        icon: FileText,
        title: 'Document Management',
        description:
            'Upload, organise, and share school documents such as policies, circulars, and certificates, with access controlled by user role.',
        badge: 'Prestige',
    },
];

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
            'Every account belongs to a defined role: Admin, Teacher, Student, or Parent. Permissions are enforced at every level so each user only sees what is relevant to them.',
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
            'Automated daily backups run in the background to keep your school data safe and recoverable. Nothing needs to be configured or triggered manually.',
    },
];

const portals = [
    {
        icon: Monitor,
        title: 'Admin Portal',
        description: 'Manage school configuration, users, sessions, fees, results, and reports from a single dashboard.',
    },
    {
        icon: Users,
        title: 'Teacher Portal',
        description: 'Teachers manage their class lists, record results, mark attendance, and view their assigned timetables.',
    },
    {
        icon: GraduationCap,
        title: 'Student Portal',
        description: 'Students can view their results, fee status, attendance record, and school notices from their own dashboard.',
    },
    {
        icon: MessageSquare,
        title: 'Parent Portal',
        description: "Parents get a dedicated view of their child's academic progress, fee balance, and school communications.",
    },
];

const highlights = [
    { label: 'Modules Available', value: '12+', icon: LayoutGrid },
    { label: 'Uptime SLA', value: '99.9%', icon: Zap },
    { label: 'Support Response', value: '< 1 hr', icon: MessageSquare },
    { label: 'Onboarding Time', value: '1 Week', icon: TrendingUp },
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
                            <a href="/contact">
                                <Button
                                    size="lg"
                                    class="bg-emerald-600 px-8 text-base text-white shadow-lg hover:bg-emerald-700"
                                >
                                    Request a Demo →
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
                                <span>Managed onboarding</span>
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
        <section id="features" class="scroll-mt-16 py-20 md:py-28">
            <div class="container mx-auto px-4">
                <div class="mb-14 text-center">
                    <div class="mb-4 inline-block rounded-full bg-emerald-50 px-4 py-1.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                        Platform Modules
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl md:text-5xl">
                        Everything Your School Needs
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                        Built for Nigerian school operations, covering everything from fees and results to admissions and ID cards. Modules labelled
                        <span class="mx-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950 dark:text-amber-400">Prestige</span>
                        require the Prestige plan.
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <Card
                        v-for="feature in features"
                        :key="feature.title"
                        class="group relative border transition-all hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-50 dark:hover:border-emerald-700 dark:hover:shadow-emerald-950/50"
                    >
                        <span
                            v-if="feature.badge"
                            class="absolute right-3 top-3 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950 dark:text-amber-400"
                        >
                            Prestige
                        </span>
                        <CardHeader class="pb-3">
                            <div class="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-50 transition-colors group-hover:bg-emerald-600 dark:bg-emerald-950 dark:group-hover:bg-emerald-600">
                                <component
                                    :is="feature.icon"
                                    class="h-5 w-5 text-emerald-600 transition-colors group-hover:text-white dark:text-emerald-400 dark:group-hover:text-white"
                                />
                            </div>
                            <CardTitle class="text-base font-semibold">{{ feature.title }}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-sm leading-relaxed">
                                {{ feature.description }}
                            </CardDescription>
                        </CardContent>
                    </Card>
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
                            <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-300">Every plan ships with a dedicated portal for each user type</p>
                        </div>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div
                                v-for="portal in portals"
                                :key="portal.title"
                                class="group flex flex-col items-center rounded-xl border border-neutral-200 bg-white p-4 text-center shadow-sm transition-colors hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-white/10 dark:bg-white/5 dark:hover:border-emerald-500/30 dark:hover:bg-white/8"
                            >
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-100 transition-colors group-hover:bg-emerald-200 dark:bg-emerald-500/15 dark:group-hover:bg-emerald-500/25">
                                    <component :is="portal.icon" class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div class="mb-1 text-sm font-semibold text-neutral-900 dark:text-white">{{ portal.title }}</div>
                                <div class="text-xs leading-relaxed text-neutral-600 dark:text-neutral-300">{{ portal.description }}</div>
                            </div>
                        </div>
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
                        Priced per session and per class arm. No recurring subscriptions,
                        no hidden extras. Choose the plan that suits your school.
                    </p>
                </div>

                <div class="mx-auto grid max-w-4xl items-start gap-8 md:grid-cols-2">
                    <!-- Scholar -->
                    <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm transition-all hover:border-neutral-300 hover:shadow-md dark:border-neutral-700 dark:bg-neutral-800 sm:p-8">
                        <div class="mb-1 text-xs font-bold uppercase tracking-widest text-neutral-400">Scholar</div>
                        <h3 class="mb-1 text-2xl font-bold">Core Operations</h3>
                        <p class="mb-6 text-sm text-neutral-500 dark:text-neutral-400">
                            The essential toolkit for day-to-day school management.
                        </p>

                        <div class="mb-6 rounded-xl bg-neutral-50 p-5 dark:bg-neutral-900/60">
                            <div class="mb-4">
                                <div class="text-xs font-medium uppercase tracking-wider text-neutral-400">Onboarding Fee</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-2xl font-bold text-neutral-900 dark:text-white">₦150k</span>
                                    <span class="mb-0.5 text-sm text-neutral-400">one-time, Year 1</span>
                                </div>
                            </div>
                            <div class="border-t border-neutral-200 pt-4 dark:border-neutral-700">
                                <div class="text-xs font-medium uppercase tracking-wider text-neutral-400">Session Setup</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-2xl font-bold text-neutral-900 dark:text-white">₦100k</span>
                                    <span class="mb-0.5 text-sm text-neutral-400">/ session</span>
                                </div>
                            </div>
                            <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-neutral-700">
                                <div class="text-xs font-bold uppercase tracking-wider text-neutral-500">Per Academic Class/Arm</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-4xl font-extrabold text-neutral-900 dark:text-white">₦60k</span>
                                    <span class="mb-1 text-sm text-neutral-400">/ class</span>
                                </div>
                                <div class="mt-1 text-xs text-neutral-400">Volume discounts from 16+ classes</div>
                            </div>
                        </div>

                        <ul class="mb-8 space-y-3 text-sm text-neutral-700 dark:text-neutral-300">
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Student &amp; parent management</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Staff management &amp; teacher portal</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Fees invoicing &amp; payment tracking</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Results computation &amp; broadsheets</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Attendance tracking (students &amp; staff)</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Class, subject &amp; session management</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Email + in-app notifications</span>
                            </li>
                        </ul>

                        <a href="/pricing" class="mb-3 block">
                            <Button variant="outline" class="w-full" size="lg">View Full Details</Button>
                        </a>
                        <a href="/contact" class="block">
                            <Button
                                variant="ghost"
                                class="w-full text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700 dark:text-emerald-400 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300"
                                size="lg"
                            >
                                Get Started →
                            </Button>
                        </a>
                    </div>

                    <!-- Prestige -->
                    <div class="relative rounded-2xl border-2 border-emerald-500 bg-white p-5 shadow-xl shadow-emerald-100 dark:bg-neutral-800 dark:shadow-emerald-900/20 sm:p-8">
                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                            <span class="rounded-full bg-emerald-600 px-4 py-1 text-xs font-bold uppercase tracking-widest text-white shadow">
                                Most Popular
                            </span>
                        </div>

                        <div class="mb-1 text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Prestige</div>
                        <h3 class="mb-1 text-2xl font-bold">Full Suite</h3>
                        <p class="mb-6 text-sm text-neutral-500 dark:text-neutral-400">
                            Everything in Scholar plus advanced tools for growing institutions.
                        </p>

                        <div class="mb-6 rounded-xl bg-emerald-50 p-5 dark:bg-emerald-950/50">
                            <div class="mb-4">
                                <div class="text-xs font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Onboarding Fee</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">₦200k</span>
                                    <span class="mb-0.5 text-sm text-emerald-600/70 dark:text-emerald-500">one-time, Year 1</span>
                                </div>
                            </div>
                            <div class="border-t border-emerald-200 pt-4 dark:border-emerald-800">
                                <div class="text-xs font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Session Setup</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">₦150k</span>
                                    <span class="mb-0.5 text-sm text-emerald-600/70 dark:text-emerald-500">/ session</span>
                                </div>
                            </div>
                            <div class="mt-4 border-t border-emerald-200 pt-4 dark:border-emerald-800">
                                <div class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Per Academic Class/Arm</div>
                                <div class="flex items-end gap-1">
                                    <span class="text-4xl font-extrabold text-emerald-700 dark:text-emerald-300">₦90k</span>
                                    <span class="mb-1 text-sm text-emerald-600/70 dark:text-emerald-500">/ class</span>
                                </div>
                                <div class="mt-1 text-xs text-emerald-600/60 dark:text-emerald-500">Volume discounts from 16+ classes</div>
                            </div>
                        </div>

                        <ul class="mb-8 space-y-3 text-sm text-neutral-700 dark:text-neutral-300">
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span class="font-medium">Everything in Scholar</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Timetable management</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Admission pipeline management</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Custom form builder</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>ID card generation &amp; printing</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>Document management</span>
                            </li>
                        </ul>

                        <a href="/pricing" class="mb-3 block">
                            <Button variant="outline" class="w-full border-emerald-300 hover:bg-emerald-50 dark:border-emerald-700 dark:hover:bg-emerald-500/10" size="lg">
                                View Full Details
                            </Button>
                        </a>
                        <a href="/contact" class="block">
                            <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700" size="lg">
                                Get Started →
                            </Button>
                        </a>
                    </div>
                </div>

                <p class="mt-8 text-center text-sm text-neutral-500">
                    Volume discounts for 16+ class arms. Onboarding fee is a one-time Year 1 cost only.
                    <a href="/pricing" class="ml-1 font-medium text-emerald-600 underline-offset-4 hover:underline dark:text-emerald-400">
                        Full pricing breakdown →
                    </a>
                </p>
                <div class="mt-6 flex justify-center">
                    <PricingCalculator />
                </div>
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
                        Get in touch for a personalised demo. We handle the full setup
                        from start to finish, and your school is live within a week.
                    </p>
                    <div class="flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <a href="/contact">
                            <Button
                                size="lg"
                                class="bg-emerald-600 px-10 text-base text-white shadow-lg hover:bg-emerald-700"
                            >
                                Request a Demo →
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
