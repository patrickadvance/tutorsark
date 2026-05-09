<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermission } from '@/composables/usePermission';
import { useRole } from '@/composables/useRole';
import { usePage } from '@inertiajs/vue3';
import type { AppPageProps } from '@/types';
import { type BreadcrumbItem } from '@/types';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    Building2,
    CreditCard,
    GraduationCap,
    Home,
    Mail,
    Phone,
    ShieldOff,
    Users,
} from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription Required', href: '/subscription-required' },
];

const { can } = usePermission();
const { hasAnyRole } = useRole();
const page = usePage<AppPageProps>();

// ── Role classification ───────────────────────────────────────────────────────

const canManage   = computed(() => can('school-subscription.manage'));
const isStudent   = computed(() => hasAnyRole(['student']));
const isGuardian  = computed(() => hasAnyRole(['guardian']));
// Anyone who is authenticated but cannot manage and isn't a student/guardian — used for staff fallback in content computed
void computed(() => !canManage.value && !isStudent.value && !isGuardian.value);

// Display name of the user's primary role (first in list)
const primaryRole = computed<string>(() => {
    const roles = (page.props.auth?.roles ?? []) as string[];
    if (!roles.length) return 'User';
    const formatted: Record<string, string> = {
        'school-admin':             'School Admin',
        'admin':                    'Administrator',
        'bursar':                   'Bursar',
        'hod':                      'Head of Department',
        'division-head':            'Division Head',
        'class-teacher':            'Class Teacher',
        'subject-head':             'Subject Head',
        'subject-teacher':          'Subject Teacher',
        'assistant-class-teacher':  'Asst. Class Teacher',
        'librarian':                'Librarian',
        'counselor':                'Counselor',
        'secretary':                'Secretary',
        'staff':                    'Staff',
        'student':                  'Student',
        'guardian':                 'Parent / Guardian',
    };
    return formatted[roles[0]] ?? roles[0];
});

// ── Per-audience content ──────────────────────────────────────────────────────

const content = computed(() => {
    if (canManage.value) {
        return {
            icon:        CreditCard,
            iconBg:      'bg-sky-100 dark:bg-sky-900/30',
            iconColor:   'text-sky-600 dark:text-sky-400',
            accentBg:    'from-sky-50 dark:from-sky-950/20',
            borderColor: 'border-sky-200 dark:border-sky-800/40',
            headline:    'Subscription Required',
            subheading:  'Your school has no active or trial subscription.',
            body:        'All school modules — student records, attendance, results, fees and more — are locked until a subscription is activated. Subscribe now to restore full access for your staff and students.',
            steps: [
                { icon: CreditCard, text: 'Browse available plans and pick the right tier for your school.' },
                { icon: ArrowRight, text: 'Subscribe or start a 14-day free trial — no card required for the trial.' },
                { icon: Users,      text: 'Your staff and students regain access immediately on activation.' },
            ],
            primaryLabel: 'Browse Plans',
            primaryHref:  '/subscription-management/plans',
            secondaryLabel: 'Subscription Dashboard',
            secondaryHref:  '/subscription-management/subscriptions',
        };
    }

    if (isStudent.value) {
        return {
            icon:        GraduationCap,
            iconBg:      'bg-amber-100 dark:bg-amber-900/30',
            iconColor:   'text-amber-600 dark:text-amber-400',
            accentBg:    'from-amber-50 dark:from-amber-950/20',
            borderColor: 'border-amber-200 dark:border-amber-800/40',
            headline:    'School Access Temporarily Unavailable',
            subheading:  'Your school\'s subscription is currently inactive.',
            body:        'Access to your academic records, results, timetable, and other resources is temporarily unavailable while your school\'s subscription is being renewed. No action is required from you — please check back later or contact your school.',
            steps: [
                { icon: BookOpen,  text: 'Your academic records and results are safe and will be accessible again shortly.' },
                { icon: Mail,      text: 'If this persists, contact your class teacher or school secretary for updates.' },
            ],
            primaryLabel: 'Go to Home',
            primaryHref:  '/',
            secondaryLabel: null,
            secondaryHref:  null,
        };
    }

    if (isGuardian.value) {
        return {
            icon:        Users,
            iconBg:      'bg-purple-100 dark:bg-purple-900/30',
            iconColor:   'text-purple-600 dark:text-purple-400',
            accentBg:    'from-purple-50 dark:from-purple-950/20',
            borderColor: 'border-purple-200 dark:border-purple-800/40',
            headline:    'School Services Temporarily Unavailable',
            subheading:  'The school\'s subscription is currently inactive.',
            body:        'Access to your child\'s academic records, fee invoices, attendance, and other school services is temporarily unavailable while the school renews its subscription. Please contact the school administration directly for urgent matters.',
            steps: [
                { icon: Phone,     text: 'Contact the school office or bursar for urgent fee and invoice queries.' },
                { icon: Mail,      text: 'Reach out to your child\'s class teacher for academic updates.' },
                { icon: Building2, text: 'All records are preserved and will be accessible once the subscription is renewed.' },
            ],
            primaryLabel: 'Go to Home',
            primaryHref:  '/',
            secondaryLabel: null,
            secondaryHref:  null,
        };
    }

    // Staff fallback (teachers, HoD, bursar, etc.)
    return {
        icon:        ShieldOff,
        iconBg:      'bg-rose-100 dark:bg-rose-900/30',
        iconColor:   'text-rose-600 dark:text-rose-400',
        accentBg:    'from-rose-50 dark:from-rose-950/20',
        borderColor: 'border-rose-200 dark:border-rose-800/40',
        headline:    'Subscription Not Active',
        subheading:  'Your school does not have an active subscription.',
        body:        'Access to all school modules has been suspended. You will not be able to view or manage records until the subscription is reinstated. Please contact your school administrator to resolve this.',
        steps: [
            { icon: AlertTriangle, text: 'All school modules including attendance, results and fee management are restricted.' },
            { icon: Mail,          text: 'Contact your School Admin or designated administrator to renew the subscription.' },
            { icon: Building2,     text: 'Your data is safe. Full access will be restored immediately upon renewal.' },
        ],
        primaryLabel: 'Go to Home',
        primaryHref:  '/',
        secondaryLabel: null,
        secondaryHref:  null,
    };
});
</script>

<template>
    <Head title="Subscription Required" />

    <SchoolLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-2xl px-4 py-6">
            <div
                class="overflow-hidden rounded-2xl border bg-linear-to-b to-background shadow-sm"
                :class="[content.accentBg, content.borderColor]"
            >
                <!-- ── Header ──────────────────────────────────────────────── -->
                <div class="flex flex-col items-center gap-4 px-6 py-10 text-center">
                    <!-- Icon -->
                    <div
                        class="flex h-16 w-16 items-center justify-center rounded-2xl shadow-sm"
                        :class="content.iconBg"
                    >
                        <component :is="content.icon" class="h-8 w-8" :class="content.iconColor" />
                    </div>

                    <!-- Role badge -->
                    <Badge variant="outline" class="text-xs font-medium">
                        {{ primaryRole }}
                    </Badge>

                    <!-- Headline -->
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ content.headline }}</h1>
                        <p class="mt-2 text-sm text-muted-foreground">{{ content.subheading }}</p>
                    </div>

                    <!-- Body text -->
                    <p class="max-w-md text-sm leading-relaxed text-muted-foreground">
                        {{ content.body }}
                    </p>

                    <!-- CTAs -->
                    <div class="mt-2 flex flex-wrap items-center justify-center gap-3">
                        <Link :href="content.primaryHref">
                            <Button class="gap-2" size="lg">
                                <component :is="canManage ? CreditCard : Home" class="h-4 w-4" />
                                {{ content.primaryLabel }}
                            </Button>
                        </Link>
                        <Link v-if="content.secondaryLabel && content.secondaryHref" :href="content.secondaryHref">
                            <Button variant="outline" size="lg" class="gap-2">
                                {{ content.secondaryLabel }}
                            </Button>
                        </Link>
                    </div>
                </div>

                <!-- ── Divider ─────────────────────────────────────────────── -->
                <div class="mx-6 border-t" />

                <!-- ── Steps / Info list ───────────────────────────────────── -->
                <div class="px-6 py-6">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {{ canManage ? 'How to restore access' : 'What this means for you' }}
                    </p>
                    <ol class="space-y-3">
                        <li
                            v-for="(step, i) in content.steps"
                            :key="i"
                            class="flex items-start gap-3 text-sm"
                        >
                            <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border bg-background text-xs font-bold text-muted-foreground shadow-sm">
                                {{ i + 1 }}
                            </div>
                            <span class="text-muted-foreground leading-snug">{{ step.text }}</span>
                        </li>
                    </ol>
                </div>

                <!-- ── Footer note for admins ──────────────────────────────── -->
                <div
                    v-if="canManage"
                    class="border-t bg-muted/30 px-6 py-4 text-center text-xs text-muted-foreground"
                >
                    Need help choosing a plan?
                    <a href="/pricing" class="font-medium text-primary underline-offset-4 hover:underline">
                        View the full pricing breakdown
                    </a>
                    or contact TutorsArk support.
                </div>

                <!-- ── Footer note for non-admins ─────────────────────────── -->
                <div
                    v-else
                    class="border-t bg-muted/30 px-6 py-4 text-center text-xs text-muted-foreground"
                >
                    If you believe this is an error, contact your school administrator for assistance.
                </div>
            </div>
        </div>
    </SchoolLayout>
</template>
