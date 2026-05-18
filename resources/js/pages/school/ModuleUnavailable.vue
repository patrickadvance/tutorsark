<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermission } from '@/composables/usePermission';
import { useRole } from '@/composables/useRole';
import { ArrowRight, CheckCircle2, CreditCard, Home, Lock, Sparkles, Zap } from 'lucide-vue-next';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    module: string;
    currentPlan: string | null;
    requiredPlans: string[];
    pricingUrl: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.module, href: '#' },
    { title: 'Not Available', href: '#' },
];

const { can } = usePermission();
const { hasAnyRole } = useRole();

const canManage  = computed(() => can('school-subscription.manage'));
const isStudent  = computed(() => hasAnyRole(['student']));
const isGuardian = computed(() => hasAnyRole(['guardian']));

// ── Plan tier theming (mirrors PlanCards.vue) ─────────────────────────────────

type TierColor = 'slate' | 'emerald' | 'violet';

interface TierTheme {
    color:       TierColor;
    icon:        typeof Zap | typeof Sparkles | null;
    dot:         string;
    ring:        string;
    badge:       string;
    checkIcon:   string;
    labelColor:  string;
}

const TIER_THEMES: Record<string, TierTheme> = {
    prestige: {
        color:      'violet',
        icon:       Zap,
        dot:        'bg-violet-500',
        ring:       'ring-violet-400 dark:ring-violet-600',
        badge:      'bg-violet-100 text-violet-700 border-violet-200 dark:bg-violet-900/40 dark:text-violet-300 dark:border-violet-700',
        checkIcon:  'text-violet-500',
        labelColor: 'text-violet-600 dark:text-violet-400',
    },
    scholar: {
        color:      'emerald',
        icon:       Sparkles,
        dot:        'bg-emerald-500',
        ring:       'ring-emerald-400 dark:ring-emerald-600',
        badge:      'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300 dark:border-emerald-700',
        checkIcon:  'text-emerald-500',
        labelColor: 'text-emerald-600 dark:text-emerald-400',
    },
    basic: {
        color:      'slate',
        icon:       null,
        dot:        'bg-slate-400',
        ring:       'ring-slate-300 dark:ring-slate-600',
        badge:      'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        checkIcon:  'text-slate-400',
        labelColor: 'text-slate-500 dark:text-slate-400',
    },
};

function tierKey(name: string | null): string {
    const n = name?.toLowerCase() ?? '';
    if (n.includes('prestige')) return 'prestige';
    if (n.includes('scholar'))  return 'scholar';
    return 'basic';
}

function tierTheme(name: string | null): TierTheme {
    return TIER_THEMES[tierKey(name)] ?? TIER_THEMES.basic;
}

// The minimum plan that unlocks this module
const unlockPlan  = computed(() => props.requiredPlans[0] ?? null);
const unlockTheme = computed(() => tierTheme(unlockPlan.value));

// All tiers in ascending order to render the upgrade path
const ALL_TIERS = ['Basic', 'Scholar', 'Prestige'];

const tierPath = computed(() =>
    ALL_TIERS.map((name) => ({
        name,
        theme:      tierTheme(name),
        isCurrent:  props.currentPlan ? tierKey(props.currentPlan) === tierKey(name) : false,
        isRequired: props.requiredPlans.some((p) => tierKey(p) === tierKey(name)),
        isAbove:    (() => {
            const required = props.requiredPlans[0];
            if (!required) return false;
            const allKeys = ['basic', 'scholar', 'prestige'];
            return allKeys.indexOf(tierKey(name)) > allKeys.indexOf(tierKey(required));
        })(),
    }))
);
</script>

<template>
    <Head :title="`${module} — Plan Required`" />

    <SchoolLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-2xl space-y-4 px-4 py-6">

            <!-- ── Admin view ──────────────────────────────────────────────── -->
            <template v-if="canManage">

                <!-- Hero card -->
                <Card class="overflow-hidden rounded-2xl bg-linear-to-b from-violet-50 to-background dark:from-violet-950/20">
                    <CardContent class="flex flex-col items-center gap-4 px-6 py-10 text-center">

                        <!-- Lock icon -->
                        <div class="relative">
                            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-violet-100 shadow-sm ring-4 ring-violet-100 dark:bg-violet-900/30 dark:ring-violet-900/40">
                                <Lock class="h-7 w-7 text-violet-600 dark:text-violet-400" />
                            </div>
                            <!-- Small unlock badge -->
                            <div
                                class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full border-2 border-background"
                                :class="unlockTheme.dot"
                            >
                                <component
                                    v-if="unlockTheme.icon"
                                    :is="unlockTheme.icon"
                                    class="h-2.5 w-2.5 text-white"
                                />
                            </div>
                        </div>

                        <!-- Module name + plan required badge -->
                        <div class="space-y-2">
                            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                                {{ module }}
                            </h1>
                            <div class="flex flex-wrap items-center justify-center gap-2">
                                <Badge
                                    v-if="currentPlan"
                                    variant="outline"
                                    class="text-xs"
                                >
                                    Current: {{ currentPlan }}
                                </Badge>
                                <Badge
                                    v-if="unlockPlan"
                                    class="border text-xs font-semibold"
                                    :class="unlockTheme.badge"
                                >
                                    <component v-if="unlockTheme.icon" :is="unlockTheme.icon" class="mr-1 h-3 w-3" />
                                    Requires {{ unlockPlan }}
                                </Badge>
                            </div>
                        </div>

                        <p  v-if="currentPlan" class="max-w-sm text-sm leading-relaxed text-muted-foreground">
                            Your school is on the <strong class="font-medium text-foreground">{{ currentPlan }}</strong> plan.
                        </p>
                        <p class="max-w-sm text-sm leading-relaxed text-muted-foreground">
                            {{ module }} is a premium module; upgrade to unlock it for your entire school instantly.
                        </p>

                        <!-- CTAs -->
                        <div class="mt-1 flex flex-wrap items-center justify-center gap-3">
                            <Link href="/subscription-management/plans">
                                <Button class="gap-2 bg-violet-600 text-white hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-700" size="lg">
                                    <Zap class="h-4 w-4" />
                                    Upgrade Plan
                                </Button>
                            </Link>
                            <Link href="/subscription-management/subscriptions">
                                <Button variant="outline" size="lg" class="gap-2">
                                    <CreditCard class="h-4 w-4" />
                                    My Subscription
                                </Button>
                            </Link>
                        </div>
                    </CardContent>
                </Card>

                <!-- Plan tier ladder -->
                <Card class="rounded-2xl">
                    <CardHeader class="border-b px-5 py-3.5">
                        <CardTitle class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Plan Tiers</CardTitle>
                    </CardHeader>
                    <CardContent class="flex items-stretch divide-x p-0">
                        <div
                            v-for="(tier, i) in tierPath"
                            :key="tier.name"
                            class="relative flex flex-1 flex-col items-center gap-2 px-4 py-5 transition-colors"
                            :class="{
                                'bg-violet-50/60 dark:bg-violet-950/20': tier.isRequired,
                                'opacity-40': !tier.isCurrent && !tier.isRequired && !tier.isAbove,
                            }"
                        >
                            <!-- Tier dot / icon -->
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-full ring-2"
                                :class="[
                                    tier.isCurrent || tier.isRequired ? tier.theme.dot : 'bg-muted',
                                    tier.isCurrent || tier.isRequired ? tier.theme.ring : 'ring-border',
                                ]"
                            >
                                <component
                                    v-if="tier.theme.icon"
                                    :is="tier.theme.icon"
                                    class="h-4 w-4 text-white"
                                />
                                <span v-else class="text-xs font-bold text-white">B</span>
                            </div>

                            <!-- Tier name -->
                            <div class="text-center">
                                <p
                                    class="text-sm font-semibold"
                                    :class="tier.isRequired ? tier.theme.labelColor : 'text-foreground'"
                                >
                                    {{ tier.name }}
                                </p>
                                <p v-if="tier.isCurrent" class="mt-0.5 text-[10px] font-medium text-muted-foreground uppercase tracking-wide">
                                    Your plan
                                </p>
                                <p v-else-if="tier.isRequired" class="mt-0.5 text-[10px] font-medium uppercase tracking-wide" :class="tier.theme.labelColor">
                                    Unlocks this
                                </p>
                            </div>

                            <!-- Check / lock -->
                            <CheckCircle2
                                v-if="tier.isRequired || tier.isAbove"
                                class="h-4 w-4"
                                :class="tier.theme.checkIcon"
                            />
                            <Lock v-else-if="!tier.isCurrent" class="h-3.5 w-3.5 text-muted-foreground/50" />

                            <!-- Arrow connector (not last) -->
                            <ArrowRight
                                v-if="i < tierPath.length - 1"
                                class="absolute -right-3 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Footer hint -->
                <p class="text-center text-xs text-muted-foreground">
                    Need help choosing a plan?
                    <a :href="pricingUrl" class="font-medium text-primary underline-offset-4 hover:underline">View pricing</a>
                    · Contact TutorsArk support for guidance.
                </p>
            </template>

            <!-- ── Non-admin view (staff / student / guardian) ─────────────── -->
            <template v-else>
                <Card class="overflow-hidden rounded-2xl">
                    <CardContent class="flex flex-col items-center gap-4 px-6 py-12 text-center">

                        <!-- Lock icon -->
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-muted">
                            <Lock class="h-6 w-6 text-muted-foreground" />
                        </div>

                        <!-- Text -->
                        <div class="space-y-1.5">
                            <h1 class="text-xl font-bold tracking-tight">{{ module }} is not available</h1>
                            <p class="text-sm text-muted-foreground">
                                <span v-if="isStudent">Your school hasn't enabled this module yet.</span>
                                <span v-else-if="isGuardian">This feature isn't enabled for your child's school.</span>
                                <span v-else>This module isn't included in your school's current plan.</span>
                            </p>
                        </div>

                        <p class="max-w-xs text-sm leading-relaxed text-muted-foreground">
                            Your school administrator can upgrade the subscription to unlock this and other advanced modules.
                        </p>

                        <!-- CTA -->
                        <Link href="/dashboard">
                            <Button variant="outline" size="lg" class="mt-1 gap-2">
                                <Home class="h-4 w-4" />
                                Back to Dashboard
                            </Button>
                        </Link>
                    </CardContent>

                    <CardFooter class="border-t bg-muted/30 px-6 py-4 text-center text-xs text-muted-foreground">
                        If you believe this is an error, contact your school administrator for assistance.
                    </CardFooter>
                </Card>
            </template>

        </div>
    </SchoolLayout>
</template>
