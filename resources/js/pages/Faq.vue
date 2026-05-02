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
                a: 'Contact our team to request a demo. We\'ll walk you through the platform and, once you\'re ready, our onboarding team will configure your school\'s workspace, import your existing data, create staff accounts, and provide hands-on training. You do not self-register — every school is set up by the TutorsArk team to ensure everything is configured correctly from day one.',
            },
            {
                id: 'onboarding-duration',
                q: 'How long does the onboarding process take?',
                a: 'Our standard onboarding window is one week from the date payment is confirmed. During that time, our team handles your school\'s configuration, data migration, and staff training. The exact timeline depends on the size of your school and the volume of historical data to be imported, but most schools are fully operational within five business days.',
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
                a: 'TutorsArk ships with 15 fully operational modules:\n\n• Admission Management — online application portal, custom forms, document uploads, status workflow, auto-enrolment on approval\n• Student Management — rich profiles, guardian records, academic enrolment\n• Fees Management — fee types, structures, invoices, discounts, partial payments, refunds, PDF invoices\n• Result Management — configurable score types, grading systems, report cards, auto-computation, publish workflow\n• Attendance Management — student & staff attendance, check-in/out, late thresholds, attendance calendar\n• Class Management — classes, arms, divisions, classrooms, academic class sessions\n• Timetable Management — period definitions, timetable builder, conflict detection\n• Subject Management — subject library, textbooks, allocation per class\n• Staff Management — profiles, departments, roles, permissions\n• Session Management — academic sessions, terms, session-scoped data\n• Authorization Management — custom roles, granular permissions, audit trails\n• ID Card Management — generate and print branded student and staff ID cards\n• Form Management — custom form builder, public links, submission tracking\n• Document Management — requests, generation, status tracking\n• User Management — user accounts, profile management, access control',
            },
            {
                id: 'scholar-vs-prestige',
                q: 'What is the difference between the Scholar and Prestige plans?',
                a: 'Scholar includes the 11 core operational modules: Student, Staff, Fees, Results, Attendance, Class, Subject, Session, User, Authorization, and School Configuration management.\n\nPrestige includes everything in Scholar plus five advanced modules: Timetable Management, Admission Management, Form Builder, ID Card Generation, and Document Management.\n\nPrestige is recommended for schools that manage online admissions, need timetable coordination, or want to issue branded ID cards and handle document requests from within the platform.',
            },
            {
                id: 'class-arms',
                q: 'Can TutorsArk handle multiple arms per class (e.g. JSS1A, JSS1B, JSS1C)?',
                a: 'Yes. TutorsArk is built around the Nigerian class-arm model. You can create any number of arms per class (JSS1A, JSS1B, JSS2A, etc.), assign subject teachers per arm, track attendance per arm, and generate results and broadsheets per arm independently. Billing is per class arm, so you only pay for what you actually use.',
            },
            {
                id: 'admission',
                q: 'How does the online admission process work?',
                a: 'TutorsArk provides a fully digital, end-to-end admissions pipeline (Prestige plan). Prospective parents or students submit applications through a public-facing, mobile-friendly form. Applications move through configurable stages (Submitted → Under Review → Approved / Rejected) with automatic notifications at each step. Applicants can track their own application status online. Once approved, the applicant is automatically converted into a full student profile — eliminating duplicate data entry.',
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
                a: 'Yes (Prestige plan). The ID Card Management module lets school administrators generate and print professionally branded ID cards for students and staff directly from the platform. Photos and key details are drawn automatically from existing profiles, so no manual data re-entry is needed.',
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
                a: 'Pricing is based on your plan and the number of class arms.\n\nScholar Plan:\n• Onboarding Fee: ₦150,000 (one-time, Year 1 only)\n• Session Setup Fee: ₦100,000 per academic session\n• Per Class Arm: ₦60,000 per session (volume discounts apply)\n\nPrestige Plan:\n• Onboarding Fee: ₦200,000 (one-time, Year 1 only)\n• Session Setup Fee: ₦150,000 per academic session\n• Per Class Arm: ₦90,000 per session (volume discounts apply)\n\nAll prices are in Nigerian Naira (₦). Use our pricing calculator on the Pricing page to get an instant estimate for your school size.',
            },
            {
                id: 'billing-model',
                q: 'How is billing structured?',
                a: 'TutorsArk uses session-based billing, not monthly subscriptions. You are invoiced once per academic session — covering the session setup fee plus the per-class-arm fee multiplied by your number of active class arms. Payment unlocks 12 months of platform access from the date it is confirmed. The one-time onboarding fee applies in Year 1 only and is not charged on renewal.',
            },
            {
                id: 'volume-discounts',
                q: 'Are there volume discounts for schools with many class arms?',
                a: 'Yes. Volume discounts apply to the per-class-arm component:\n\n• 1–15 class arms: Standard rate (₦60k Scholar / ₦90k Prestige)\n• 16–25 class arms: 10% discount (₦54k Scholar / ₦81k Prestige)\n• 26+ class arms: 15% discount (₦51k Scholar / ₦76.5k Prestige)\n\nThe session setup fee remains fixed regardless of class count.',
            },
            {
                id: 'no-free-trial',
                q: 'Is there a free trial?',
                a: 'TutorsArk does not offer a self-serve free trial. Instead, we offer a fully guided live demo where our team walks you through the platform using realistic school data. This is more valuable than a trial account you explore alone — you see exactly how TutorsArk would work for your specific school. Onboarding begins only after payment is confirmed.',
            },
            {
                id: 'renewal',
                q: 'What happens when we renew for the next academic session?',
                a: 'Renewal is straightforward. You pay the session setup fee plus the per-class-arm fee for your current number of arms. The onboarding fee is not charged again. Our team will update your session configuration, carry over all persistent records (students, staff, fees history, results), and have your school ready for the new session within one to two business days.',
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

