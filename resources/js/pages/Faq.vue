<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Head, Link } from '@inertiajs/vue3';
import {
    BookOpen, CreditCard,
    HelpCircle, Mail, MessageSquare,
    Search, Shield, Zap,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineOptions({ layout: MarketingLayout });

const searchQuery = ref('');

const categories = [
    {
        id: 'getting-started',
        num: '1',
        title: 'Getting Started',
        icon: Zap,
        items: [
            {
                id: 'what-is-tutorsark',
                q: 'What is TutorsArk?',
                a: 'TutorsArk is a comprehensive, cloud-based school management system designed specifically for Nigerian educational institutions. It streamlines every aspect of school operations — from the first admission application through to publishing student results and generating ID cards — in a single, intuitive platform. Our multi-tenant architecture ensures each school has its own completely isolated, secure workspace, fully compliant with NDPR and NDPA regulations.',
            },
            {
                id: 'what-schools',
                q: 'What types of schools is TutorsArk designed for?',
                a: 'TutorsArk is purpose-built for Nigerian nursery, primary, and secondary schools (both private and government-assisted). It is equally suited to small single-campus schools and larger multi-arm institutions. The platform scales with your school — whether you have 5 class arms or over 50.',
            },
            {
                id: 'how-to-start',
                q: 'How do I get started?',
                a: 'Getting started is quick and entirely self-serve. Head to the Register page, choose your plan (Basic, Scholar, or Prestige) and billing cycle (monthly, termly, or annual), then fill in your school details and account credentials. Your workspace is created instantly and your 14-day free trial begins immediately — no payment required upfront.\n\nIf you would prefer a guided walkthrough before committing, you can request a live demo from the Contact page and our team will walk you through the platform using realistic school data.',
            },
            {
                id: 'onboarding-duration',
                q: 'How long does setup take?',
                a: 'Because TutorsArk is self-serve, your workspace is ready the moment you complete registration — there is no waiting period. You can log in, configure your school profile, create sessions, add staff, and begin recording data on the same day.\n\nIf you need help migrating historical data from a previous system, our team is available to assist. Most schools complete their initial setup within a day or two of registering.',
            },
            {
                id: 'no-technical-skills',
                q: 'Do I need technical skills to use TutorsArk?',
                a: 'No technical expertise is required. TutorsArk is designed for simplicity — if you can use a web browser, you can use TutorsArk. We provide hands-on training sessions, written documentation, and direct support to ensure every staff member is confident with the platform from day one.',
            },
        ],
    },
    {
        id: 'features',
        num: '2',
        title: 'Modules & Features',
        icon: BookOpen,
        items: [
            {
                id: 'core-modules',
                q: 'What modules does TutorsArk include?',
                a: 'TutorsArk ships with 16 fully operational modules across three plan tiers:\n\nAll plans (Basic and above) — 11 modules:\n• Student Management — rich profiles, guardian records, academic enrolment\n• Staff Management — profiles, departments, roles, permissions\n• Fees Management — fee types, structures, invoices, discounts, partial payments, refunds, PDF invoices\n• Result Management — configurable score types, grading systems, report cards, auto-computation, publish workflow\n• Attendance Management — student & staff attendance, late thresholds, attendance calendar\n• Class Management — classes, arms, classrooms, academic class sessions\n• Subject Management — subject library, textbooks, allocation per class\n• Session Management — academic sessions, terms, session-scoped data\n• User Management — user accounts, profile management, access control\n• Authorization Management — custom roles, granular permissions, audit trails\n• School Configuration — school profile, branding, and system-wide settings\n\nScholar plan adds — 3 modules:\n• Admission Management — online application portal, document uploads, status workflow, auto-enrolment on approval\n• ID Card Management — generate and print branded student and staff ID cards\n• Timetable Management — period definitions, timetable builder, conflict detection\n\nPrestige plan adds — 2 modules:\n• Form Management — custom form builder, public links, submission tracking\n• Document Management — document requests, generation, and status tracking',
            },
            {
                id: 'scholar-vs-prestige',
                q: 'What is the difference between the Basic, Scholar, and Prestige plans?',
                a: 'All three plans share a foundation of 11 core operational modules — covering student and staff management, fees, results, attendance, class organisation, subjects, sessions, user accounts, authorization, and school configuration.\n\nScholar builds on Basic by adding three modules: Admission Management (online application pipeline), ID Card Generation (branded student and staff IDs), and Timetable Management (period-based timetable builder with conflict detection).\n\nPrestige builds on Scholar by adding two more: Form Builder (custom forms for applications and surveys) and Document Management (document requests, generation, and tracking). That is 16 modules in total.\n\nChoose Basic for full day-to-day operational management. Upgrade to Scholar if you need online admissions and ID cards. Choose Prestige if you also need custom form workflows and document management.',
            },
            {
                id: 'class-arms',
                q: 'Can TutorsArk handle multiple arms per class (e.g. JSS1A, JSS1B, JSS1C)?',
                a: 'Yes. TutorsArk is built around the Nigerian class-arm model. You can create any number of arms per class (JSS1A, JSS1B, JSS2A, etc.), assign subject teachers per arm, track attendance per arm, and generate results and broadsheets per arm independently. Each plan includes a class arm limit: Basic supports up to 10 arms, Scholar up to 30, and Prestige up to 50.',
            },
            {
                id: 'admission',
                q: 'How does the online admission process work?',
                a: 'TutorsArk provides a fully digital, end-to-end admissions pipeline (Scholar plan). Prospective parents or students submit applications through a public-facing, mobile-friendly form. Applications move through configurable stages (Submitted → Under Review → Approved / Rejected) with automatic notifications at each step. Applicants can track their own application status online. Once approved, the applicant is automatically converted into a full student profile — eliminating duplicate data entry.',
            },
            {
                id: 'results',
                q: 'How does result management and report card generation work?',
                a: 'Teachers enter scores per subject per student through a simple interface. The system automatically computes totals, averages, class positions, and grades based on your school\'s custom grading system (e.g. A1–F9 or percentage bands). Behavioural and psychomotor traits (Punctuality, Neatness, Cooperation) can be recorded alongside academic scores. Professional PDF report cards are generated on demand. Results are only visible to students and parents after an authorised staff member deliberately publishes them — email notifications are sent at the moment of publication.',
            },
            {
                id: 'grading',
                q: 'Can we customise the grading system for our school?',
                a: 'Yes. TutorsArk supports fully configurable grading systems. You can define your own grade boundaries, grade labels (A1, B2, B3, etc. or custom labels), remarks, and score type weightings (e.g. 20% CA, 80% Exam, or custom splits). Different grading configurations can be applied per academic session or term.',
            },
            {
                id: 'fees',
                q: 'Can TutorsArk handle partial payments, discounts, and refunds?',
                a: 'Yes — in full. You can define unlimited fee types (Tuition, PTA Levy, Sports, Boarding, etc.) with different amounts per class. The system supports partial payments with automatic outstanding balance tracking, per-line discounts and full waivers for scholarship students, and a formal refund workflow (Requested → Approved → Processed). Auto-generated PDF invoices are available to parents at any time.',
            },
            {
                id: 'parent-access',
                q: 'How do parents and students access their information?',
                a: 'Parents and students have their own dedicated login portal where they can view attendance records, published results, fee invoices and payment history, and any school notifications. Access is controlled by the school — parents only see data for their own child(ren), and results are only visible after the school explicitly publishes them.',
            },
            {
                id: 'teacher-mobile',
                q: 'Can teachers enter scores and attendance from their phones?',
                a: 'Yes. TutorsArk is fully responsive and works on any modern smartphone browser. Teachers can record attendance, enter assessment scores, and view class lists from their mobile devices without installing any app. The interface is optimised for touch input to make mobile data entry fast and accurate.',
            },
            {
                id: 'id-cards',
                q: 'Can TutorsArk generate student and staff ID cards?',
                a: 'Yes (Scholar plan). The ID Card Management module lets school administrators generate and print professionally branded ID cards for students and staff directly from the platform. Photos and key details are drawn automatically from existing profiles, so no manual data re-entry is needed.',
            },
        ],
    },
    {
        id: 'pricing',
        num: '3',
        title: 'Pricing & Plans',
        icon: CreditCard,
        items: [
            {
                id: 'cost',
                q: 'How much does TutorsArk cost?',
                a: 'TutorsArk offers three subscription plans with monthly, termly (4-month), or annual billing:\n\nBasic Plan — up to 10 class arms, 120 students, 30 staff\n• Monthly: ₦60,000/month\n• Termly: ₦216,000 every 4 months (10% saving vs monthly)\n• Annual: ₦540,000/year (25% saving vs monthly)\n\nScholar Plan — up to 30 class arms, unlimited students & staff\n• Monthly: ₦90,000/month\n• Termly: ₦324,000 every 4 months\n• Annual: ₦810,000/year (25% saving)\n\nPrestige Plan — up to 50 class arms, unlimited students & staff\n• Monthly: ₦120,000/month\n• Termly: ₦432,000 every 4 months\n• Annual: ₦1,080,000/year (25% saving)\n\nAll prices are in Nigerian Naira (₦). Every plan starts with a 14-day free trial — no payment required to get started. See the Pricing page for a full side-by-side breakdown.',
            },
            {
                id: 'billing-model',
                q: 'How is billing structured?',
                a: 'TutorsArk uses subscription-based billing. You choose a plan (Basic, Scholar, or Prestige) and a billing cycle (monthly, termly, or annual) when you register. Termly billing covers four months of access; annual billing covers twelve months and offers a 25% saving compared to the monthly rate.\n\nAll new subscriptions start with a 14-day free trial — no payment is collected during the trial. There are no per-class-arm charges and no setup fees. Prices are quoted and payable in Nigerian Naira (₦).',
            },
            {
                id: 'volume-discounts',
                q: 'What are the class arm limits for each plan?',
                a: 'Each plan is designed to accommodate schools of different sizes:\n\n• Basic — up to 10 class arms, 120 students, 30 staff\n• Scholar — up to 30 class arms, unlimited students & staff\n• Prestige — up to 50 class arms, unlimited students & staff\n\nIf your school has more than 50 class arms, please contact us to discuss a custom arrangement. Upgrading to a higher plan is available at any time — you gain access to the higher tier\'s modules immediately and billing adjusts from the next cycle.',
            },
            {
                id: 'no-free-trial',
                q: 'Is there a free trial?',
                a: 'Yes — every new school registration includes a 14-day free trial with full access to all features in your selected plan. No payment information is required to start your trial.\n\nSimply register, choose your plan and billing cycle, and your trial begins immediately. You can explore the platform, configure your school, add staff, and test every module. At the end of 14 days, subscribe to continue — or walk away with no charges and no obligations.',
            },
            {
                id: 'renewal',
                q: 'What happens when we renew for the next academic session?',
                a: 'Subscription renewal happens automatically at the end of each billing cycle. We send a reminder before the renewal date so you can review or update your plan.\n\nIf you upgrade your plan before renewal, you gain access to higher-tier modules immediately. Downgrades take effect from the next billing period.\n\nIf you choose not to renew, your account enters a 30-day read-only window during which you can export all your data at no charge. After 30 days the account is deactivated; data is retained for a further 60 days before permanent deletion.',
            },
        ],
    },
    {
        id: 'security',
        num: '4',
        title: 'Security & Compliance',
        icon: Shield,
        items: [
            {
                id: 'data-security',
                q: 'How secure is my school\'s data?',
                a: 'Security is built into every layer of TutorsArk:\n\n• SSL/TLS encryption for all data in transit\n• AES-256 encryption for data at rest\n• Automated daily backups with point-in-time recovery\n• Role-based access controls with granular permissions per module\n• Full audit trails — every sensitive action is logged with timestamp and user attribution\n• Multi-tenant isolation — your data is never accessible to another school\n• UUID-based resource routing to prevent enumeration attacks\n• Regular security audits',
            },
            {
                id: 'data-access-control',
                q: 'Who can access sensitive data like exam results and fee records?',
                a: 'Access is controlled entirely by your school\'s administrator. The Authorization Management module lets you define custom roles with granular permissions — for example, a class teacher can enter scores for their class but cannot view another class\'s results or any fee records. A bursar can manage fee payments but may have no access to academic results. Parents only ever see their own child\'s data, and results are hidden until the school publishes them.',
            },
            {
                id: 'ndpr',
                q: 'Is TutorsArk NDPR and NDPA compliant?',
                a: 'Yes. TutorsArk is fully compliant with the Nigeria Data Protection Regulation (NDPR) 2019 and the Nigeria Data Protection Act (NDPA) 2023. We implement lawful data processing practices, obtain proper consent for data collection, and honour all data subject rights including access, rectification, erasure, portability, and the right to object.',
            },
            {
                id: 'multi-tenant',
                q: 'Is our data shared with or visible to other schools on the platform?',
                a: 'Never. TutorsArk uses a strict multi-tenant architecture where each school\'s data is completely isolated at the database level. Your student records, fees data, results, and staff information are never accessible to any other school or external user. Every school operates in its own dedicated, secure workspace.',
            },
        ],
    },
    {
        id: 'support',
        num: '5',
        title: 'Support & Operations',
        icon: MessageSquare,
        items: [
            {
                id: 'support-type',
                q: 'What kind of support do you offer?',
                a: 'We provide dedicated onboarding support, written documentation, and direct access to our support team via email (support@tutorsark.com) and phone (+234 810 130 0226) during business hours (Monday–Friday, 9:00 AM–6:00 PM WAT). For urgent technical issues, email support is monitored outside business hours. Every school is assigned an onboarding contact who stays available through the initial setup period.',
            },
            {
                id: 'data-migration',
                q: 'Can you migrate data from our existing system?',
                a: 'Yes. Our onboarding team assists with importing existing student records, staff profiles, and historical data. TutorsArk supports bulk import via spreadsheets for key data types including student profiles, academic scores, and fee records. We\'ll guide you through every step to ensure a smooth, error-free migration — you do not need to start from scratch.',
            },
            {
                id: 'staff-accounts',
                q: 'Can I add or remove staff accounts myself?',
                a: 'Yes. School administrators have full control over user accounts through the User Management module. You can create new accounts, assign roles and permissions, deactivate users who leave, and reset passwords — all without contacting TutorsArk support. Changes take effect immediately.',
            },
            {
                id: 'data-after-cancellation',
                q: 'What happens to our data if we stop using TutorsArk?',
                a: 'If you choose not to renew, your school\'s data remains accessible in read-only mode for 30 days after your access period ends, giving you time to export everything you need. After 30 days the account is deactivated but data is retained for a further 60 days before permanent deletion. We can provide a full data export in standard formats (CSV/Excel) on request at no charge during the export window.',
            },
            {
                id: 'uptime',
                q: 'What is TutorsArk\'s uptime and availability?',
                a: 'TutorsArk is hosted on certified cloud infrastructure with a high-availability configuration. We target 99.9% uptime. Scheduled maintenance windows, when necessary, are communicated in advance to all school administrators. Any unplanned incidents are communicated via email and our monitoring systems alert our engineering team to issues in real time.',
            },
        ],
    },
];

const filteredCategories = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return categories;
    return categories
        .map((cat) => ({
            ...cat,
            items: cat.items.filter(
                (item) => item.q.toLowerCase().includes(q) || item.a.toLowerCase().includes(q),
            ),
        }))
        .filter((cat) => cat.items.length > 0);
});

const totalResults = computed(() =>
    filteredCategories.value.reduce((acc, cat) => acc + cat.items.length, 0),
);
</script>

<template>
    <Head title="FAQ — TutorsArk">
        <meta name="description" content="Find answers to common questions about TutorsArk school management system — modules, pricing, security, compliance, and support." />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-neutral-950 py-16 md:py-24">
        <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"></div>
        <div class="container relative mx-auto px-4 text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-semibold text-emerald-400">
                <HelpCircle class="h-4 w-4" />
                FAQ
            </div>
            <h1 class="mb-4 text-4xl font-bold text-white sm:text-5xl">Frequently Asked Questions</h1>
            <p class="mx-auto max-w-4xl text-lg text-neutral-300">
                Find answers to common questions about TutorsArk school management system
            </p>
            <!-- Search bar in hero -->
            <div class="mx-auto mt-8 max-w-xl">
                <div class="relative">
                    <Search class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-neutral-400" />
                    <Input
                        v-model="searchQuery"
                        placeholder="Search questions..."
                        class="h-12 rounded-xl border-neutral-700 bg-neutral-800/80 pl-12 text-white placeholder:text-neutral-500 focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
            </div>
        </div>
    </section>

    <!-- Content -->
    <section class="py-16 md:py-24">
        <div class="container mx-auto max-w-4xl px-4">

            <!-- No results -->
            <div v-if="searchQuery && totalResults === 0" class="rounded-2xl border-2 border-dashed border-gray-200 py-16 text-center dark:border-neutral-700">
                <HelpCircle class="mx-auto mb-4 h-12 w-12 text-gray-300 dark:text-neutral-600" />
                <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">No results for "{{ searchQuery }}"</h3>
                <p class="mb-6 text-gray-500 dark:text-gray-400">Try a different search term or browse the categories below.</p>
                <Link href="/contact" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 font-semibold text-white hover:bg-emerald-700">
                    <Mail class="h-4 w-4" />
                    Ask our support team
                </Link>
            </div>

            <!-- Search result count -->
            <div v-if="searchQuery && totalResults > 0" class="mb-8 flex items-center gap-2">
                <Badge variant="secondary" class="text-sm">{{ totalResults }} result{{ totalResults === 1 ? '' : 's' }}</Badge>
                <span class="text-sm text-gray-500 dark:text-gray-400">for "{{ searchQuery }}"</span>
                <button class="ml-auto text-sm text-emerald-600 hover:underline dark:text-emerald-400" @click="searchQuery = ''">Clear search</button>
            </div>

            <!-- Categories -->
            <div class="space-y-12">
                <div v-for="category in filteredCategories" :key="category.id" class="space-y-3">
                    <!-- Category heading -->
                    <div class="mb-6 flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">
                            {{ category.num }}
                        </span>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white md:text-3xl">{{ category.title }}</h2>
                    </div>

                    <!-- Accordion -->
                    <Accordion type="multiple" class="space-y-3">
                        <AccordionItem
                            v-for="item in category.items"
                            :key="item.id"
                            :value="item.id"
                            class="rounded-2xl border-2 border-gray-200 bg-white shadow-sm transition-all hover:border-emerald-300 hover:shadow-md dark:border-neutral-700 dark:bg-neutral-900 dark:hover:border-emerald-800"
                        >
                            <AccordionTrigger class="px-6 py-5 text-left font-semibold text-gray-900 hover:text-emerald-600 hover:no-underline dark:text-white dark:hover:text-emerald-400 data-[state=open]:text-emerald-600 dark:data-[state=open]:text-emerald-400">
                                {{ item.q }}
                            </AccordionTrigger>
                            <AccordionContent class="px-6 pb-6 text-base leading-relaxed text-gray-600 dark:text-gray-400">
                                <div class="whitespace-pre-line">{{ item.a }}</div>
                            </AccordionContent>
                        </AccordionItem>
                    </Accordion>
                </div>
            </div>

            <!-- Bottom CTA -->
            <div class="mt-16 rounded-3xl bg-neutral-950 p-12 text-center text-white shadow-2xl">
                <div class="mx-auto max-w-2xl">
                    <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-sm">
                        <MessageSquare class="h-7 w-7" />
                    </div>
                    <h3 class="mb-3 text-2xl font-bold md:text-3xl">Still have questions?</h3>
                    <p class="mb-8 text-base leading-relaxed text-neutral-400">
                        Our friendly support team is ready to help you every step of the way.
                    </p>
                    <Link
                        href="/contact"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-8 py-4 font-bold text-emerald-700 shadow-xl transition-all hover:-translate-y-0.5 hover:shadow-2xl"
                    >
                        <Mail class="h-5 w-5" />
                        Contact Support Team
                    </Link>
                </div>
            </div>

        </div>
    </section>
</template>

