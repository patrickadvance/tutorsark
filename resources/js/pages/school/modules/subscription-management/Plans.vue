<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import PlanCards from '@/components/PlanCards.vue';
import { type BreadcrumbItem, type Plan } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Separator } from '@/components/ui/separator';
import { CheckCircle2, CalendarDays, CreditCard, History, AlertTriangle, ArrowRight, TrendingUp, Loader2, Info } from 'lucide-vue-next';

interface CurrentSubscription {
    id: number;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    billing_cycle: 'monthly' | 'termly' | 'annual';
    amount: number;
    currency: string;
    starts_at: string | null;
    ends_at: string | null;
    plan: { id: number; name: string; slug: string; sort_order: number } | null;
    has_unpaid_invoice: boolean;
}

interface BillingCycleOption {
    value: 'monthly' | 'termly' | 'annual';
    label: string;
}

const props = defineProps<{
    school: { id: number; name: string };
    currentSubscription: CurrentSubscription | null;
    plans: Plan[];
    billingCycles: BillingCycleOption[];
    permissions: { canView: boolean; canManage: boolean };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription', href: '/subscription-management/subscriptions' },
    { title: 'Plans', href: '/subscription-management/plans' },
];

const form = useForm({
    plan_id: props.plans[0]?.id ?? null,
    billing_cycle: 'monthly' as 'monthly' | 'termly' | 'annual',
});

// ── Dialog state ──────────────────────────────────────────────────────────────
const upgradeDialogOpen = ref(false);
const selectedDialogPlan = ref<Plan | null>(null);
const dialogCycle = ref<'monthly' | 'termly' | 'annual'>('monthly');

// Only ACTIVE subscriptions can upgrade — TRIAL schools should pay their existing invoice,
// GRACE schools should renew first. Mirrors the backend guard in SchoolSubscriptionController.
const isUpgrade = computed(
    () => !!props.currentSubscription && props.currentSubscription.status === 'active',
);

const selectedDialogPrice = computed(() =>
    selectedDialogPlan.value?.prices.find((p) => p.billing_cycle === dialogCycle.value) ?? null,
);

/** Client-side prorated cost preview (mirrors the backend calculation). */
const proratedPreview = computed(() => {
    if (!isUpgrade.value || !props.currentSubscription || !selectedDialogPrice.value) return null;

    const now      = new Date();
    const endsAt   = props.currentSubscription.ends_at   ? new Date(props.currentSubscription.ends_at)   : null;
    const startsAt = props.currentSubscription.starts_at ? new Date(props.currentSubscription.starts_at) : null;

    if (!endsAt || !startsAt) return null;

    const MS_PER_DAY    = 1000 * 60 * 60 * 24;
    const totalDays     = Math.max(1, Math.round((endsAt.getTime() - startsAt.getTime()) / MS_PER_DAY));
    const remainingDays = Math.max(0, Math.round((endsAt.getTime() - now.getTime()) / MS_PER_DAY));

    const oldAmount   = props.currentSubscription.amount;
    const newAmount   = Number(selectedDialogPrice.value.amount);
    const isDiffCycle = props.currentSubscription.billing_cycle !== dialogCycle.value;

    // Unified formula for all upgrade types: charge full new-cycle price minus a credit
    // for unused days on the old subscription. The school always gets a complete new billing
    // window on payment, so the credit approach is correct regardless of cycle change.
    // Mirrors GenerateSubscriptionInvoice backend logic exactly.
    const credit       = Math.round((remainingDays / totalDays) * oldAmount * 100) / 100;
    const proratedTotal = Math.max(0, Math.round((newAmount - credit) * 100) / 100);

    return { totalDays, remainingDays, oldAmount, newAmount, proratedTotal, credit, isDiffCycle };
});

const actionEndpoint = computed(() =>
    isUpgrade.value
        ? '/subscription-management/plans/switch'
        : '/subscription-management/plans/subscribe',
);

const statusBadgeClass = computed(() => {
    const map: Record<string, string> = {
        success:     'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300 dark:border-emerald-800',
        info:        'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-900/40 dark:text-blue-300 dark:border-blue-800',
        warning:     'bg-amber-100 text-amber-700 border-amber-200 dark:bg-amber-900/40 dark:text-amber-300 dark:border-amber-800',
        destructive: 'bg-red-100 text-red-700 border-red-200 dark:bg-red-900/40 dark:text-red-300 dark:border-red-800',
        secondary:   'bg-yellow-100 text-yellow-700 border-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 dark:border-yellow-800',
        outline:     'bg-muted text-muted-foreground border-border',
    };
    return map[props.currentSubscription?.status_variant ?? 'outline'] ?? map.outline;
});

const daysRemaining = computed(() => {
    if (!props.currentSubscription?.ends_at) return 0;
    return Math.max(0, Math.round((new Date(props.currentSubscription.ends_at).getTime() - Date.now()) / 86_400_000));
});



function money(amount: number | string, currency = 'NGN'): string {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(Number(amount));
}

function date(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function setDialogCycle(c: 'monthly' | 'termly' | 'annual') {
    if (isCycleDisabled(c)) return;
    dialogCycle.value = c;
    form.billing_cycle = c;
}

/** Returns true when a billing cycle is not a valid upgrade for the selected dialog plan. */
function isCycleDisabled(cycleValue: 'monthly' | 'termly' | 'annual'): boolean {
    if (!isUpgrade.value || !props.currentSubscription || !selectedDialogPlan.value) return false;

    // Hide any cycle whose price is not strictly greater than what is currently being paid —
    // this covers both same-tier cycle upgrades and higher-tier plans with cheaper cycles.
    const cyclePrice = (selectedDialogPlan.value.prices ?? []).find((p) => p.billing_cycle === cycleValue);
    return !cyclePrice || Number(cyclePrice.amount) <= props.currentSubscription.amount;
}

function handlePlanSubscribe(payload: { plan: Plan; cycle: 'monthly' | 'termly' | 'annual' }) {
    selectedDialogPlan.value = payload.plan;

    // Auto-select the first valid (non-disabled) cycle for this plan
    const cycleOrder: Array<'monthly' | 'termly' | 'annual'> = ['monthly', 'termly', 'annual'];
    const firstValid = cycleOrder.find((c) => {
        if (!isUpgrade.value || !props.currentSubscription) return true;
        const currentSortOrder  = props.currentSubscription.plan?.sort_order ?? 0;
        const selectedSortOrder = payload.plan.sort_order ?? 0;
        if (selectedSortOrder > currentSortOrder) return true;
        const p = (payload.plan.prices ?? []).find((pp) => pp.billing_cycle === c);
        return !!p && Number(p.amount) > props.currentSubscription.amount;
    }) ?? payload.cycle;

    dialogCycle.value = firstValid;
    form.plan_id = payload.plan.id;
    form.billing_cycle = firstValid;
    upgradeDialogOpen.value = true;
}

function handleCycleChange(cycle: 'monthly' | 'termly' | 'annual') {
    form.billing_cycle = cycle;
}

function confirm() {
    form
        .transform((data) => ({ ...data, plan_id: Number(data.plan_id) }))
        .post(actionEndpoint.value, {
            preserveScroll: true,
            onSuccess: () => {
                upgradeDialogOpen.value = false;
                selectedDialogPlan.value = null;
            },
        });
}
</script>

<template>
    <Head title="Subscription Plans" />

    <SchoolLayout :breadcrumbs="breadcrumbs" title="Subscription Plans">
        <div class="space-y-6">
            <!-- ── Hero + current plan combined ─────────────────────────── -->
            <section class="overflow-hidden rounded-3xl border bg-linear-to-br from-sky-50 via-background to-background shadow-sm dark:from-sky-950/20">
                <div class="flex flex-col gap-6 p-6 lg:flex-row lg:items-center lg:justify-between lg:p-8">
                    <!-- Left: title + description -->
                    <div class="space-y-2 lg:max-w-xl">
                        <Badge variant="secondary" class="w-fit">Plan Catalog</Badge>
                        <h1 class="text-3xl font-bold tracking-tight">
                            {{ isUpgrade ? 'Upgrade Your Plan' : 'Choose the Right Plan' }}
                        </h1>
                        <p class="text-sm text-muted-foreground sm:text-base">
                            {{ isUpgrade
                                ? 'Select a higher-tier plan. A prorated invoice will cover the cost difference for the remaining period.'
                                : 'Subscribe your school to unlock modules and features from the plans below.' }}
                        </p>
                        <div class="pt-1">
                            <Link href="/subscription-management/subscriptions">
                                <Button variant="outline" size="sm" class="gap-1.5">
                                    <History class="h-4 w-4" />
                                    Back to Subscriptions
                                </Button>
                            </Link>
                        </div>
                    </div>

                    <!-- Right: current plan mini-card -->
                    <div v-if="currentSubscription" class="shrink-0 lg:min-w-[260px]">
                        <div class="rounded-2xl border bg-background/80 p-5 shadow-sm backdrop-blur-sm">
                            <div class="mb-3 flex items-center justify-between gap-3">
                                <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Current Plan</span>
                                <Badge class="border text-xs" :class="statusBadgeClass">
                                    {{ currentSubscription.status_label }}
                                </Badge>
                            </div>
                            <div class="text-xl font-bold leading-tight">{{ currentSubscription.plan?.name ?? '—' }}</div>
                            <div class="mt-3 space-y-1.5 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="capitalize text-muted-foreground">{{ currentSubscription.billing_cycle }}</span>
                                    <span class="font-semibold">{{ money(currentSubscription.amount, currentSubscription.currency) }}</span>
                                </div>
                                <div v-if="currentSubscription.ends_at" class="flex items-center gap-1.5 text-muted-foreground">
                                    <CalendarDays class="h-3.5 w-3.5 shrink-0" />
                                    <span>Ends {{ date(currentSubscription.ends_at) }}</span>
                                    <span v-if="daysRemaining > 0" class="ml-auto font-medium text-foreground">{{ daysRemaining }} day{{ daysRemaining > 1 ? 's' : '' }} left</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <PlanCards
                :plans="plans"
                :show-view-details="false"
                :show-public-cta="false"
                :show-subscribe-button="permissions.canManage"
                :subscribe-button-label="isUpgrade ? 'Upgrade' : 'Subscribe'"
                :active-plan="isUpgrade && currentSubscription?.plan ? {
                    id: String(currentSubscription.plan.id),
                    sortOrder: currentSubscription.plan.sort_order,
                    amount: currentSubscription.amount,
                    billingCycle: currentSubscription.billing_cycle,
                } : null"
                @subscribe="handlePlanSubscribe"
                @cycle-change="handleCycleChange"
            />

            <div v-if="!permissions.canManage" class="rounded-lg border border-destructive/20 bg-destructive/5 p-4 text-sm text-destructive">
                <AlertTriangle class="mb-1 h-4 w-4" />
                You don't have permission to manage subscriptions. Contact your administrator.
            </div>
        </div>
    </SchoolLayout>

    <!-- ── Subscribe / Upgrade Dialog ──────────────────────────────────────── -->
    <Dialog v-model:open="upgradeDialogOpen">
        <DialogContent class="max-h-[90vh] overflow-auto rounded-lg">
            <DialogHeader>
                <div class="flex text-start items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 dark:bg-sky-900/30">
                        <TrendingUp v-if="isUpgrade" class="h-5 w-5 text-sky-600 dark:text-sky-400" />
                        <CreditCard v-else class="h-5 w-5 text-sky-600 dark:text-sky-400" />
                    </div>
                    <div>
                        <DialogTitle class="leading-snug">
                            {{ isUpgrade ? 'Upgrade to' : 'Subscribe to' }} {{ selectedDialogPlan?.name }}
                        </DialogTitle>
                        <DialogDescription class="mt-1">
                            {{ isUpgrade
                                ? 'A prorated invoice will be generated for the cost difference. Pay within 6 hours to activate the upgrade — unpaid invoices are cancelled automatically.'
                                : 'A new subscription will be created for your school.' }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="space-y-4 py-1">
                <!-- Unpaid invoice warning — blocks upgrade -->
                <div
                    v-if="isUpgrade && currentSubscription?.has_unpaid_invoice"
                    class="flex items-start gap-2.5 rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                >
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>
                        You have an unpaid invoice on your current subscription.
                        <Link href="/subscription-management/invoices" class="font-semibold underline underline-offset-2">
                            Pay it first
                        </Link>
                        before upgrading.
                    </span>
                </div>

                <!-- Current → New (upgrade mode) -->
                <div v-if="isUpgrade && currentSubscription" class="rounded-lg border bg-muted/40 p-3 text-sm">
                    <div class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        <Info class="h-3.5 w-3.5" />
                        Current Subscription
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ currentSubscription.plan?.name }}</span>
                        <ArrowRight class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        <span class="font-semibold text-sky-700 dark:text-sky-300">{{ selectedDialogPlan?.name }}</span>
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        Expires {{ date(currentSubscription.ends_at) }}
                        · {{ money(currentSubscription.amount, currentSubscription.currency) }} / {{ currentSubscription.billing_cycle }}
                    </div>
                </div>

                <!-- Billing cycle selector -->
                <div>
                    <Label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-muted-foreground">Billing Cycle</Label>
                    <div class="flex gap-2">
                        <button
                            v-for="c in billingCycles.filter((c) => !isCycleDisabled(c.value))"
                            :key="c.value"
                            class="flex-1 rounded-lg border px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                dialogCycle === c.value
                                    ? 'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300'
                                    : 'hover:bg-muted/50 text-muted-foreground'
                            "
                            @click="setDialogCycle(c.value)"
                        >
                            {{ c.label }}
                        </button>
                    </div>
                </div>

                <!-- Price highlight -->
                <div v-if="selectedDialogPrice" class="flex items-center justify-between rounded-xl border-2 border-sky-200 bg-sky-50 px-4 py-3 dark:border-sky-800 dark:bg-sky-900/20">
                    <div>
                        <div class="text-xs text-muted-foreground">{{ selectedDialogPlan?.name }}</div>
                        <div class="text-2xl font-bold text-sky-700 dark:text-sky-300">
                            {{ money(Number(selectedDialogPrice.amount), selectedDialogPlan?.currency) }}
                        </div>
                        <div class="text-xs capitalize text-muted-foreground">{{ dialogCycle }}</div>
                    </div>
                    <Badge v-if="selectedDialogPrice.percentage_saved" class="bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        Save {{ selectedDialogPrice.percentage_saved }}%
                    </Badge>
                </div>

                <!-- Prorated breakdown (upgrade mode) -->
                <div
                    v-if="isUpgrade && proratedPreview"
                    class="rounded-lg border p-3 text-sm"
                    :class="
                        proratedPreview.proratedTotal > 0
                            ? 'border-amber-200 bg-amber-50 dark:border-amber-800/50 dark:bg-amber-900/10'
                            : 'border-destructive/20 bg-destructive/5'
                    "
                >
                    <div
                        class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide"
                        :class="proratedPreview.proratedTotal > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-destructive'"
                    >
                        <TrendingUp class="h-3.5 w-3.5" />
                        Prorated Upgrade Cost
                    </div>
                    <div class="space-y-1">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Days remaining in current cycle</span>
                            <span class="font-medium">{{ proratedPreview.remainingDays }} / {{ proratedPreview.totalDays }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">{{ proratedPreview.isDiffCycle ? 'New plan price' : 'New plan rate' }}</span>
                            <span class="font-medium">{{ money(proratedPreview.newAmount, currentSubscription?.currency) }}</span>
                        </div>
                        <div v-if="proratedPreview.isDiffCycle && proratedPreview.credit !== null" class="flex justify-between text-emerald-700 dark:text-emerald-400">
                            <span>Credit (unused {{ currentSubscription?.billing_cycle }} days)</span>
                            <span class="font-medium">− {{ money(proratedPreview.credit, currentSubscription?.currency) }}</span>
                        </div>
                        <div v-else class="flex justify-between">
                            <span class="text-muted-foreground">Current plan rate</span>
                            <span class="font-medium">{{ money(proratedPreview.oldAmount, currentSubscription?.currency) }}</span>
                        </div>
                        <Separator class="my-1.5" />
                        <div class="flex justify-between font-semibold">
                            <span>Invoice due (within 6 hours)</span>
                            <span :class="proratedPreview.proratedTotal > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-destructive'">
                                {{ money(Math.max(0, proratedPreview.proratedTotal), currentSubscription?.currency) }}
                            </span>
                        </div>
                    </div>
                    <p v-if="proratedPreview.proratedTotal <= 0" class="mt-2 text-xs text-destructive">
                        This plan does not represent a higher-tier upgrade. Please choose a higher-tier plan.
                    </p>
                </div>

                <!-- Modules included -->
                <div v-if="(selectedDialogPlan?.modules ?? []).length">
                    <Label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-muted-foreground">Modules Included</Label>
                    <div class="grid grid-cols-2 gap-1">
                        <div
                            v-for="mod in (selectedDialogPlan?.modules ?? [])"
                            :key="mod.id"
                            class="flex items-center gap-1.5 text-sm"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5 shrink-0 text-sky-500" />
                            {{ mod.name }}
                        </div>
                    </div>
                </div>
            </div>

            <DialogFooter>
                <div class="flex justify-end items-center gap-4">
                    <Button variant="outline" :disabled="form.processing" @click="upgradeDialogOpen = false">
                        Cancel
                    </Button>
                    <Button
                        :disabled="
                            form.processing
                            || !selectedDialogPlan
                            || (isUpgrade && currentSubscription?.has_unpaid_invoice)
                            || (isUpgrade && proratedPreview !== null && proratedPreview.proratedTotal <= 0)
                        "
                        @click="confirm"
                    >
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Processing…' : (isUpgrade ? 'Confirm Upgrade' : 'Confirm Subscription') }}
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
