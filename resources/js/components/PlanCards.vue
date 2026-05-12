<script setup lang="ts">
import { ref, computed } from 'vue';
import Autoplay from 'embla-carousel-autoplay';
import { Button } from '@/components/ui/button';
import {
    Carousel,
    CarouselContent,
    CarouselItem,
    CarouselNext,
    CarouselPrevious,
} from '@/components/ui/carousel';
import type { Plan } from '@/types';
import { CheckCircle2, ChevronDown, ChevronUp, Lock, Sparkles, Star, Zap } from 'lucide-vue-next';

type BillingCycle = 'monthly' | 'termly' | 'annual';

const cycles: { value: BillingCycle; label: string }[] = [
    { value: 'monthly', label: 'Monthly'  },
    { value: 'termly',  label: 'Per Term' },
    { value: 'annual',  label: 'Annual'   },
];

const cycleLabel: Record<BillingCycle, string> = {
    monthly: 'month',
    termly:  'term',
    annual:  'year',
};

const MODULES_VISIBLE = 5;

// Per-position visual theme: index 0 = Basic, 1 = Scholar (featured), 2 = Prestige
const themes = [
    {
        accentText: 'text-slate-500 dark:text-slate-400',
        border:     'border border-border shadow-sm hover:shadow-md',
        headerBg:   'bg-muted/20',
        badge:      null as string | null,
        priceFg:    'text-foreground',
        check:      'text-slate-500 dark:text-slate-400',
        savingBg:   'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        ctaClass:   'w-full',
        ctaVariant: 'default' as const,
        dot:        'bg-slate-400',
    },
    {
        accentText: 'text-emerald-600 dark:text-emerald-400',
        border:     'border-2 border-emerald-500 shadow-xl shadow-emerald-100/80 dark:shadow-emerald-900/20',
        headerBg:   'bg-linear-to-br from-emerald-50 to-background dark:from-emerald-950/20',
        badge:      'Most Popular' as string | null,
        priceFg:    'text-emerald-700 dark:text-emerald-300',
        check:      'text-emerald-500',
        savingBg:   'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        ctaClass:   'w-full bg-emerald-600 hover:bg-emerald-700 text-white border-0',
        ctaVariant: 'default' as const,
        dot:        'bg-emerald-500',
    },
    {
        accentText: 'text-violet-500 dark:text-violet-400',
        border:     'border border-violet-200 dark:border-violet-800 shadow-sm hover:shadow-md',
        headerBg:   'bg-linear-to-br from-violet-50 to-background dark:from-violet-950/20',
        badge:      null as string | null,
        priceFg:    'text-violet-700 dark:text-violet-300',
        check:      'text-violet-500',
        savingBg:   'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
        ctaClass:   'w-full bg-violet-600 hover:bg-violet-700 text-white border-0',
        ctaVariant: 'default' as const,
        dot:        'bg-violet-500',
    },
] as const;

// Icon per position (Basic has none, Scholar = Sparkles, Prestige = Zap)
const planIcons = [null, Sparkles, Zap] as const;

const props = withDefaults(
    defineProps<{
        plans: Plan[];
        showViewDetails?: boolean;
        showPublicCta?: boolean;
        showSubscribeButton?: boolean;
        subscribeButtonLabel?: string;
        /** Pass to enable smart per-plan button states (upgrade vs current vs locked). */
        activePlan?: {
            id: string;
            sortOrder: number;
            amount: number;
            billingCycle: string;
        } | null;
    }>(),
    {
        showViewDetails:       true,
        showPublicCta:         true,
        showSubscribeButton:   false,
        subscribeButtonLabel:  'Subscribe',
        activePlan:            null,
    },
);

const emit = defineEmits<{
    subscribe:   [payload: { plan: Plan; cycle: BillingCycle }];
    cycleChange: [cycle: BillingCycle];
}>();

const cycle = ref<BillingCycle>('monthly');
const expandedPlans = ref<Set<string>>(new Set());

function setCycle(value: BillingCycle) {
    if (cycle.value === value) return;
    cycle.value = value;
    emit('cycleChange', value);
}

function toggleModules(planId: string) {
    if (expandedPlans.value.has(planId)) {
        expandedPlans.value.delete(planId);
    } else {
        expandedPlans.value.add(planId);
    }
}

const displayPlans = computed(() =>
    [...props.plans]
        .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0))
        .slice(0, 3),
);

/**
 * For each plan, return only the modules NOT in the previous plan (tier diff).
 * Plan 0 → all modules; Plan 1+ → diff against the plan before it.
 */
const planModuleDiffs = computed(() =>
    displayPlans.value.map((plan, i) => {
        const current = plan.modules ?? [];
        if (i === 0) return current;
        const prevIds = new Set((displayPlans.value[i - 1]?.modules ?? []).map((m) => m.id));
        return current.filter((m) => !prevIds.has(m.id));
    }),
);

/** Best savings % across all plans for the given non-monthly cycle (for the toggle badge). */
function bestSavingsForCycle(c: BillingCycle): number | null {
    if (c === 'monthly') return null;
    const vals = displayPlans.value
        .map((plan) => (plan.prices ?? []).find((p) => p.billing_cycle === c)?.percentage_saved ?? 0)
        .filter((s) => s > 0);
    return vals.length ? Math.max(...vals) : null;
}

function priceFor(plan: Plan) {
    const p = (plan.prices ?? []).find((pp) => pp.billing_cycle === cycle.value);
    if (!p) return { formatted: '—', savings: null as number | null };
    return {
        formatted: new Intl.NumberFormat('en-NG', {
            style: 'currency', currency: plan.currency || 'NGN', maximumFractionDigits: 0,
        }).format(Number(p.amount)),
        savings: p.percentage_saved > 0 ? p.percentage_saved : null,
    };
}

type ButtonState = 'upgradeable' | 'current' | 'locked';

function planButtonInfo(plan: Plan): { label: string; state: ButtonState } {
    if (!props.activePlan || !props.showSubscribeButton) {
        return { label: props.subscribeButtonLabel, state: 'upgradeable' };
    }

    const planSort   = plan.sort_order ?? 0;
    const activeSort = props.activePlan.sortOrder;

    if (planSort < activeSort) return { label: 'Lower Tier', state: 'locked' };

    if (planSort === activeSort) {
        const p = (plan.prices ?? []).find((pp) => pp.billing_cycle === cycle.value);
        return Number(p?.amount ?? 0) > props.activePlan.amount
            ? { label: 'Upgrade Cycle', state: 'upgradeable' }
            : { label: 'Current Plan',  state: 'current'     };
    }

    return { label: props.subscribeButtonLabel, state: 'upgradeable' };
}
</script>

<template>
    <!-- ── Billing cycle toggle ─────────────────────────────────────────── -->
    <div class="mb-10 flex justify-center">
        <div class="inline-flex gap-1 rounded-xl border bg-muted p-1.5 shadow-inner">
            <button
                v-for="c in cycles"
                :key="c.value"
                class="relative rounded-lg px-5 py-2 text-sm font-medium transition-all duration-200"
                :class="
                    cycle === c.value
                        ? 'bg-background shadow text-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="setCycle(c.value)"
            >
                {{ c.label }}
                <span
                    v-if="c.value !== 'monthly' && bestSavingsForCycle(c.value)"
                    class="ml-1.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-400"
                >
                    Save {{ bestSavingsForCycle(c.value) }}%
                </span>
            </button>
        </div>
    </div>

    <!-- ── Plan cards ───────────────────────────────────────────────────── -->
    <!-- slidesPerView: 1 mobile → 2 tablet → 3 desktop (Embla basis pattern) -->
    <Carousel
        :opts="{ align: 'start', loop: true }"
        :plugins="[Autoplay({ delay: 5000, stopOnMouseEnter: true, stopOnInteraction: false })]"
        class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
    >
        <CarouselContent class="-ml-4 items-stretch">
            <CarouselItem
                v-for="(plan, i) in displayPlans"
                :key="plan.id"
                class="pl-4 basis-full sm:basis-1/2 lg:basis-1/3"
            >
                    <div
                        :class="[
                            'relative flex flex-col overflow-hidden rounded-2xl bg-background transition-all duration-200 h-full',
                            themes[i]?.border ?? themes[0].border,
                        ]"
                    >
                        <!-- Diagonal ribbon for featured card -->
                        <div
                            v-if="themes[i]?.badge"
                            class="absolute -right-8 top-6 z-10 rotate-45 bg-emerald-600 px-10 py-1 text-[10px] font-bold uppercase tracking-widest text-white shadow"
                        >
                            {{ themes[i].badge }}
                        </div>

                        <!-- ── Card Header ─────────────────────────────────────────── -->
                        <div :class="['px-6 pt-7 pb-6', themes[i]?.headerBg ?? '']">
                            <!-- Plan icon + tier label -->
                            <div class="mb-3 flex items-center gap-2">
                                <div
                                    v-if="planIcons[i]"
                                    :class="[
                                        'flex h-7 w-7 items-center justify-center rounded-lg',
                                        i === 1 ? 'bg-emerald-100 dark:bg-emerald-900/40' : 'bg-violet-100 dark:bg-violet-900/40',
                                    ]"
                                >
                                    <component :is="planIcons[i]" :class="['h-4 w-4', themes[i]?.accentText ?? '']" />
                                </div>
                                <span :class="['text-xs font-bold uppercase tracking-widest', themes[i]?.accentText ?? '']">
                                    {{ plan.name }}
                                </span>
                            </div>

                            <h3 class="text-xl font-bold leading-snug tracking-tight">
                                {{ (plan.description || '').split('.')[0] || plan.name }}
                            </h3>
                            <p class="mt-1.5 line-clamp-2 text-xs text-muted-foreground">{{ plan.description }}</p>

                            <div class="mt-5">
                                <div class="flex items-end gap-2">
                                    <span :class="['text-4xl font-extrabold leading-none tracking-tight', themes[i]?.priceFg ?? 'text-foreground']">
                                        {{ priceFor(plan).formatted }}
                                    </span>
                                    <span class="mb-1 text-sm text-muted-foreground">/ {{ cycleLabel[cycle] }}</span>
                                </div>
                                <div class="mt-2 flex h-5 items-center">
                                    <span
                                        v-if="cycle !== 'monthly' && priceFor(plan).savings"
                                        :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold', themes[i]?.savingBg ?? '']"
                                    >
                                        Save {{ priceFor(plan).savings }}%
                                    </span>
                                    <span v-else class="text-xs text-muted-foreground">Billed {{ cycle }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mx-6 border-t" />

                        <!-- ── Card Body ───────────────────────────────────────────── -->
                        <div class="flex flex-1 flex-col gap-5 px-6 pt-5 pb-2">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full border bg-muted/40 px-2.5 py-1 text-xs font-medium">
                                    <span :class="['h-1.5 w-1.5 rounded-full', themes[i]?.dot ?? 'bg-primary']" />
                                    {{ plan.limits?.class_arms ? `${plan.limits.class_arms} class arms` : 'Unlimited arms' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border bg-muted/40 px-2.5 py-1 text-xs font-medium">
                                    <span :class="['h-1.5 w-1.5 rounded-full', themes[i]?.dot ?? 'bg-primary']" />
                                    {{ plan.limits?.students ? `Up to ${plan.limits.students} students` : 'All students' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border bg-muted/40 px-2.5 py-1 text-xs font-medium">
                                    <span :class="['h-1.5 w-1.5 rounded-full', themes[i]?.dot ?? 'bg-primary']" />
                                    {{ plan.limits.staff ? `${plan.limits.staff} staff accounts` : 'All staff' }}
                                </span>
                            </div>

                            <div>
                                <p v-if="i > 0" class="mb-2.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                                    <CheckCircle2 class="h-3.5 w-3.5 shrink-0 text-emerald-500" />
                                    Everything in
                                    <span class="font-semibold text-foreground">{{ displayPlans[i - 1].name }}</span>,
                                    plus:
                                </p>
                                <p v-else class="mb-2.5 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    Modules included
                                </p>
                                <ul class="space-y-1.5">
                                    <li
                                        v-for="mod in (expandedPlans.has(plan.id) ? planModuleDiffs[i] : planModuleDiffs[i].slice(0, MODULES_VISIBLE))"
                                        :key="mod.id"
                                        class="flex items-center gap-2 text-sm"
                                    >
                                        <CheckCircle2 :class="['h-4 w-4 shrink-0', themes[i]?.check ?? 'text-primary']" />
                                        {{ mod.name }}
                                    </li>
                                </ul>
                                <button
                                    v-if="planModuleDiffs[i].length > MODULES_VISIBLE"
                                    class="mt-2 flex items-center gap-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                                    @click="toggleModules(plan.id)"
                                >
                                    <ChevronDown v-if="!expandedPlans.has(plan.id)" class="h-3.5 w-3.5" />
                                    <ChevronUp   v-else                              class="h-3.5 w-3.5" />
                                    {{ expandedPlans.has(plan.id) ? 'Show less' : `+${planModuleDiffs[i].length - MODULES_VISIBLE} more modules` }}
                                </button>
                            </div>
                        </div>

                        <!-- ── Card Footer ─────────────────────────────────────────── -->
                        <div class="flex flex-col gap-2.5 px-6 pb-6 pt-5">
                            <template v-if="showPublicCta">
                                <a :href="'/register?plan=' + plan.slug + '&cycle=' + cycle" class="block w-full">
                                    <Button :class="themes[i]?.ctaClass ?? 'w-full'" size="lg">
                                        Get Started — {{ plan.name }}
                                    </Button>
                                </a>
                                <a v-if="showViewDetails" href="/pricing" class="block w-full">
                                    <Button variant="ghost" class="w-full text-muted-foreground" size="sm">View Full Details</Button>
                                </a>
                            </template>
                            <template v-else-if="showViewDetails && !showSubscribeButton">
                                <a href="/pricing" class="block w-full">
                                    <Button variant="outline" class="w-full" size="lg">View Full Details</Button>
                                </a>
                            </template>
                            <template v-if="showSubscribeButton">
                                <div
                                    v-if="planButtonInfo(plan).state === 'current'"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-muted-foreground/25 bg-muted/30 py-3 text-sm font-medium text-muted-foreground"
                                >
                                    <Star class="h-4 w-4 fill-current opacity-70" />
                                    Your Current Plan
                                </div>
                                <Button
                                    v-else-if="planButtonInfo(plan).state === 'locked'"
                                    disabled variant="outline" class="w-full cursor-not-allowed opacity-40" size="lg"
                                >
                                    <Lock class="mr-2 h-4 w-4" />Not Available
                                </Button>
                                <Button
                                    v-else
                                    :class="themes[i]?.ctaClass ?? 'w-full'"
                                    size="lg"
                                    @click="emit('subscribe', { plan, cycle })"
                                >
                                    {{ planButtonInfo(plan).label }}
                                </Button>
                            </template>
                        </div>
                    </div>
            </CarouselItem>
        </CarouselContent>
        <div class="mt-4 flex items-center justify-center gap-4">
            <CarouselPrevious class="static translate-y-0"/>
            <CarouselNext class="static translate-y-0"/>
        </div>
    </Carousel>

    <p class="mt-6 text-center text-sm text-muted-foreground">
        Save up to 25% with annual billing. All plans include a 14-day free trial.
        <a href="/pricing" class="ml-1 font-medium text-emerald-600 underline-offset-4 hover:underline dark:text-emerald-400">
            Full pricing breakdown →
        </a>
    </p>
</template>
