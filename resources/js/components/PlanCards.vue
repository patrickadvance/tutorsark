<script setup lang="ts">
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import type { Plan } from '@/types';
import { CheckCircle2, Lock, Star } from 'lucide-vue-next';

type BillingCycle = 'monthly' | 'termly' | 'annual';

const cycles: { value: BillingCycle; label: string }[] = [
    { value: 'monthly', label: 'Monthly' },
    { value: 'termly',  label: 'Per Term' },
    { value: 'annual',  label: 'Annual' },
];

const cycleLabel: Record<BillingCycle, string> = {
    monthly: 'per month',
    termly:  'per term',
    annual:  'per year',
};

// Per-position visual theme: [Basic, Scholar (featured), Prestige]
const themes = [
    {
        label:      'text-neutral-400',
        border:     'border border-neutral-200 dark:border-neutral-700',
        shadow:     'shadow-sm hover:shadow-md',
        badge:      null,
        price:      'text-primary',
        check:      'text-primary',
        btnClass:   'border-neutral-300 hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-500/10',
        btnVariant: 'outline' as const,
        ctaClass:   'bg-primary text-primary-foreground hover:bg-primary/90',
    },
    {
        label:      'text-emerald-600 dark:text-emerald-400',
        border:     'border-2 border-emerald-500',
        shadow:     'shadow-xl shadow-emerald-100 dark:shadow-emerald-900/20',
        badge:      'Most Popular',
        price:      'text-emerald-700 dark:text-emerald-300',
        check:      'text-emerald-600 dark:text-emerald-400',
        btnClass:   'border-emerald-300 hover:bg-emerald-50 dark:border-emerald-700 dark:hover:bg-emerald-500/10',
        btnVariant: 'outline' as const,
        ctaClass:   'bg-emerald-600 text-white hover:bg-emerald-700',
    },
    {
        label:      'text-indigo-500 dark:text-indigo-400',
        border:     'border border-indigo-200 dark:border-indigo-700',
        shadow:     'shadow-sm hover:shadow-md',
        badge:      null,
        price:      'text-indigo-700 dark:text-indigo-300',
        check:      'text-indigo-500 dark:text-indigo-400',
        btnClass:   'border-indigo-300 hover:bg-indigo-50 dark:border-indigo-700 dark:hover:bg-indigo-500/10',
        btnVariant: 'outline' as const,
        ctaClass:   'bg-indigo-600 text-white hover:bg-indigo-700',
    },
] as const;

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
        showViewDetails: true,
        showPublicCta: true,
        showSubscribeButton: false,
        subscribeButtonLabel: 'Subscribe',
        activePlan: null,
    },
);

const emit = defineEmits<{
    subscribe: [payload: { plan: Plan; cycle: BillingCycle }];
    cycleChange: [cycle: BillingCycle];
}>();

const cycle = ref<BillingCycle>('monthly');

function setCycle(value: BillingCycle) {
    if (cycle.value === value) return;
    cycle.value = value;
    emit('cycleChange', value);
}

const displayPlans = computed(() =>
    [...props.plans]
    .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0))
        .slice(0, 3),
);

/**
 * For each plan, return only the modules that are NOT in the previous plan.
 * Plan 0 → all modules; Plan 1+ → diff against the one before it.
 */
const planModuleDiffs = computed(() => {
    return displayPlans.value.map((plan, i) => {
        const currentModules = plan.modules ?? [];
        if (i === 0) return currentModules;
        const prevModules = displayPlans.value[i - 1]?.modules ?? [];
        const prevIds = new Set(prevModules.map((m) => m.id));
        return currentModules.filter((m) => !prevIds.has(m.id));
    });
});

function priceFor(plan: Plan): string {
    const p = (plan.prices ?? []).find((pp) => pp.billing_cycle === cycle.value);
    if (!p) return '—';
    return new Intl.NumberFormat('en-NG', {
        style:                 'currency',
        currency:              plan.currency || 'NGN',
        maximumFractionDigits: 0,
    }).format(Number(p.amount));
}

type ButtonState = 'upgradeable' | 'current' | 'locked';

interface PlanButtonInfo {
    label: string;
    state: ButtonState;
    disabled: boolean;
}

function planButtonInfo(plan: Plan): PlanButtonInfo {
    if (!props.activePlan || !props.showSubscribeButton) {
        return { label: props.subscribeButtonLabel, state: 'upgradeable', disabled: false };
    }

    const planSortOrder = plan.sort_order ?? 0;
    const activeSortOrder = props.activePlan.sortOrder;

    // Lower tier → always locked
    if (planSortOrder < activeSortOrder) {
        return { label: 'Lower Tier', state: 'locked', disabled: true };
    }

    // Same tier — check if the currently selected cycle is a value upgrade
    if (planSortOrder === activeSortOrder) {
        const cyclePrice = (plan.prices ?? []).find((p) => p.billing_cycle === cycle.value);
        const newAmount = cyclePrice ? Number(cyclePrice.amount) : 0;
        if (newAmount > props.activePlan.amount) {
            return { label: 'Upgrade Cycle', state: 'upgradeable', disabled: false };
        }
        return { label: 'Current Plan', state: 'current', disabled: true };
    }

    // Higher tier → upgradeable
    return { label: props.subscribeButtonLabel, state: 'upgradeable', disabled: false };
}
</script>

<template>
    <!-- Billing cycle toggle -->
    <div class="mb-10 flex justify-center">
        <div class="inline-flex gap-1 rounded-lg border bg-muted p-1">
            <button
                v-for="c in cycles"
                :key="c.value"
                class="relative rounded-md px-4 py-1.5 text-sm font-medium transition-colors"
                :class="
                    cycle === c.value
                        ? 'bg-white shadow text-foreground dark:bg-neutral-800'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="setCycle(c.value)"
            >
                {{ c.label }}
                <template v-if="c.value !== 'monthly' && displayPlans.length">
                    <span
                        v-if="(displayPlans[0].prices ?? []).find(p => p.billing_cycle === c.value)?.percentage_saved"
                        class="ml-1.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400"
                    >
                        -{{ (displayPlans[0].prices ?? []).find(p => p.billing_cycle === c.value)?.percentage_saved }}%
                    </span>
                </template>
            </button>
        </div>
    </div>

    <!-- Plan cards — 3-column grid; middle card lifted -->
    <div class="mx-auto grid max-w-5xl gap-6 md:grid-cols-3">
        <Card
            v-for="(plan, i) in displayPlans"
            :key="plan.id"
            :class="[
                'relative flex flex-col bg-white dark:bg-neutral-800 transition-all',
                themes[i]?.border  ?? themes[0].border,
                themes[i]?.shadow  ?? themes[0].shadow,
                i === 1 ? 'md:-mt-4 md:mb-4' : '',
            ]"
        >
            <!-- Featured badge -->
            <div v-if="themes[i]?.badge" class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                <Badge class="bg-emerald-600 px-4 py-1 text-xs font-bold uppercase tracking-widest text-white shadow hover:bg-emerald-600">
                    {{ themes[i].badge }}
                </Badge>
            </div>

            <CardHeader :class="['pb-4', i === 1 ? 'pt-8' : '']">
                <div :class="['mb-1 text-xs font-bold uppercase tracking-widest', themes[i]?.label ?? themes[0].label]">
                    {{ plan.name }}
                </div>
                <CardTitle class="text-2xl font-bold">{{ (plan.description || '').split('.')[0] || plan.name }}</CardTitle>
                <CardDescription class="mt-1 text-sm">
                    Up to {{ plan.limits?.class_arms ?? '∞' }} class arms
                </CardDescription>
            </CardHeader>

            <CardContent class="flex flex-1 flex-col space-y-5">
                <!-- Price block -->
                <div class="rounded-xl bg-neutral-50 p-4 dark:bg-neutral-900/60">
                    <div class="text-sm capitalize text-muted-foreground">{{ cycle }}</div>
                    <div :class="['text-3xl font-bold', themes[i]?.price ?? themes[0].price]">
                        {{ priceFor(plan) }}
                    </div>
                    <div class="text-xs text-muted-foreground">{{ cycleLabel[cycle] }}</div>
                </div>

                <!-- Modules list -->
                <div>
                    <!-- Inheritance hint for plans 2+ -->
                    <p v-if="i > 0" class="mb-2 text-xs text-muted-foreground">
                        Everything in <span class="font-semibold">{{ displayPlans[i - 1].name }}</span>, plus:
                    </p>
                    <div :class="['mb-2 text-xs font-bold uppercase tracking-widest text-neutral-400', i > 0 ? '' : '']">
                        {{ i === 0 ? 'Modules Included' : 'New Modules' }}
                    </div>
                    <div class="space-y-1.5">
                        <div
                            v-for="mod in planModuleDiffs[i]"
                            :key="mod.id"
                            class="flex items-center gap-2 text-sm"
                        >
                            <CheckCircle2 :class="['h-4 w-4 shrink-0', themes[i]?.check ?? themes[0].check]" />
                            <span>{{ mod.name }}</span>
                        </div>
                    </div>
                </div>
            </CardContent>

            <CardFooter class="mt-4 flex flex-col gap-3">
                <a v-if="showViewDetails" href="/pricing" class="block w-full">
                    <Button
                        :variant="themes[i]?.btnVariant ?? 'outline'"
                        :class="['w-full', themes[i]?.btnClass ?? '']"
                        size="lg"
                    >
                        View Full Details
                    </Button>
                </a>
                <a v-if="showPublicCta" :href="'/register?plan=' + displayPlans[i]?.slug + '&cycle=' + cycle" class="block w-full">
                    <Button :class="['w-full', themes[i]?.ctaClass ?? '']" size="lg">
                        Get Started with {{ plan.name }}
                    </Button>
                </a>

                <template v-if="showSubscribeButton">
                    <!-- Current plan indicator -->
                    <div
                        v-if="planButtonInfo(plan).state === 'current'"
                        class="flex w-full items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/30 bg-muted/30 py-2.5 text-sm font-medium text-muted-foreground"
                    >
                        <Star class="h-4 w-4" />
                        Current Plan
                    </div>

                    <!-- Locked / lower tier -->
                    <Button
                        v-else-if="planButtonInfo(plan).state === 'locked'"
                        disabled
                        variant="outline"
                        class="w-full cursor-not-allowed opacity-40"
                        size="lg"
                    >
                        <Lock class="mr-2 h-4 w-4" />
                        Not Available
                    </Button>

                    <!-- Upgradeable -->
                    <Button
                        v-else
                        class="w-full"
                        size="lg"
                        @click="emit('subscribe', { plan, cycle })"
                    >
                        {{ planButtonInfo(plan).label }}
                    </Button>
                </template>
            </CardFooter>
        </Card>
    </div>

    <p class="mt-8 text-center text-sm text-neutral-500">
        Save up to 25% with annual billing. All plans start with a 14-day free trial.
        <a href="/pricing" class="ml-1 font-medium text-emerald-600 underline-offset-4 hover:underline dark:text-emerald-400">
            Full pricing breakdown →
        </a>
    </p>
</template>
