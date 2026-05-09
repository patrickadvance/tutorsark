<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import {
    ArrowRight,
    CalendarDays,
    CheckCircle2,
    Clock,
    CreditCard,
    FileText,
    Loader2,
    RefreshCw,
    ShieldAlert,
    Timer,
    TrendingUp,
    XCircle,
} from 'lucide-vue-next';

export interface ActiveSubscription {
    id: number;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    billing_cycle: 'monthly' | 'termly' | 'annual';
    amount: number;
    currency: string;
    trial_ends_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    grace_period_ends_at: string | null;
    auto_renew: boolean;
    unpaid_invoices_count: number;
    unpaid_invoice_id: number | null;
    unpaid_invoice_amount: number | null;
    unpaid_invoice_currency: string | null;
    unpaid_invoice_due_date: string | null;
    plan: { id: number; name: string; slug: string; sort_order?: number } | null;
}

const props = defineProps<{
    subscription: ActiveSubscription;
    pendingUpgrade?: ActiveSubscription | null;
    schoolName: string;
    canManage: boolean;
}>();

const emit = defineEmits<{
    (e: 'renew', subscription: ActiveSubscription): void;
    (e: 'toggle-auto-renew', subscription: ActiveSubscription): void;
}>();

// ── Paystack inline payment ───────────────────────────────────────────────────

const paying = ref(false);
const payingPending = ref(false);

onMounted(() => {
    if (!document.querySelector('script[src*="js.paystack.co"]')) {
        const script = document.createElement('script');
        script.src = 'https://js.paystack.co/v2/inline.js';
        script.async = true;
        document.head.appendChild(script);
    }
});

async function pay(invoiceId: number, loadingRef: ReturnType<typeof ref<boolean>>) {
    if (!invoiceId || loadingRef.value) return;

    loadingRef.value = true;

    try {
        const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        const res = await fetch(`/subscription-management/invoices/${invoiceId}/pay`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const json = await res.json();

        if (!res.ok) {
            alert(json.message ?? 'Could not initiate payment. Please try again.');
            loadingRef.value = false;
            return;
        }

        const { access_code, reference } = json as { access_code: string; reference: string };

        const PaystackPop = (window as unknown as { PaystackPop: new () => { resumeTransaction: (code: string, opts: object) => void } }).PaystackPop;
        const popup = new PaystackPop();

        popup.resumeTransaction(access_code, {
            onSuccess: () => {
                router.get(`/subscription-management/invoices/${invoiceId}/pay/callback?reference=${reference}`);
            },
            onCancel: () => {
                loadingRef.value = false;
            },
        });
    } catch {
        alert('An unexpected error occurred. Please try again.');
        loadingRef.value = false;
    }
}

function payNow() {
    if (props.subscription.unpaid_invoice_id) {
        pay(props.subscription.unpaid_invoice_id, paying);
    }
}

function payPendingNow() {
    if (props.pendingUpgrade?.unpaid_invoice_id) {
        pay(props.pendingUpgrade.unpaid_invoice_id, payingPending);
    }
}

// ── Computed helpers ──────────────────────────────────────────────────────────

const now = new Date();

const endsAt  = computed(() => props.subscription.ends_at  ? new Date(props.subscription.ends_at)  : null);
const startsAt = computed(() => props.subscription.starts_at ? new Date(props.subscription.starts_at) : null);
const graceEndsAt = computed(() => props.subscription.grace_period_ends_at ? new Date(props.subscription.grace_period_ends_at) : null);

/** Total cycle length in days */
const totalDays = computed(() => {
    if (!startsAt.value || !endsAt.value) return 0;
    return Math.max(1, Math.round((endsAt.value.getTime() - startsAt.value.getTime()) / 86_400_000));
});

/** Days consumed so far */
const daysUsed = computed(() => {
    if (!startsAt.value) return 0;
    return Math.min(totalDays.value, Math.max(0, Math.round((now.getTime() - startsAt.value.getTime()) / 86_400_000)));
});

/** Days remaining in the main subscription period */
const daysRemaining = computed(() => {
    if (!endsAt.value) return 0;
    return Math.max(0, Math.round((endsAt.value.getTime() - now.getTime()) / 86_400_000));
});

/** Days remaining in grace period */
const graceDaysRemaining = computed(() => {
    if (!graceEndsAt.value) return 0;
    return Math.max(0, Math.round((graceEndsAt.value.getTime() - now.getTime()) / 86_400_000));
});

/** 0–100 progress through the billing cycle */
const progressPct = computed(() => {
    if (totalDays.value === 0) return 100;
    return Math.min(100, Math.round((daysUsed.value / totalDays.value) * 100));
});

const status = computed(() => props.subscription.status);

const isGrace     = computed(() => status.value === 'past_due');
const isExpired   = computed(() => status.value === 'expired');
const isCancelled = computed(() => status.value === 'cancelled');
const isPending   = computed(() => status.value === 'pending');

const canRenew = computed(() =>
    props.canManage
    && ['past_due', 'expired'].includes(status.value),
);

const hasPendingUpgrade = computed(() => !!props.pendingUpgrade && props.pendingUpgrade.status === 'pending');

/** Hours until the pending invoice is due (0 = overdue) */
const pendingDueInHours = computed(() => {
    if (!props.pendingUpgrade?.unpaid_invoice_due_date) return null;
    const diff = new Date(props.pendingUpgrade.unpaid_invoice_due_date).getTime() - now.getTime();
    return Math.max(0, Math.round(diff / 3_600_000));
});

// ── Theming by status ─────────────────────────────────────────────────────────

const theme = computed(() => {
    switch (status.value) {
        case 'active':   return { from: 'from-emerald-50 dark:from-emerald-950/20', bar: 'bg-emerald-500', icon: CheckCircle2, iconClass: 'text-emerald-500' };
        case 'trial':    return { from: 'from-blue-50 dark:from-blue-950/20',     bar: 'bg-blue-500',    icon: Timer,         iconClass: 'text-blue-500'    };
        case 'past_due': return { from: 'from-amber-50 dark:from-amber-950/20',   bar: 'bg-amber-400',   icon: ShieldAlert,   iconClass: 'text-amber-500'   };
        case 'expired':  return { from: 'from-red-50 dark:from-red-950/20',       bar: 'bg-red-400',     icon: XCircle,       iconClass: 'text-red-500'     };
        case 'pending':  return { from: 'from-amber-50 dark:from-amber-950/20',   bar: 'bg-amber-400',   icon: Clock,         iconClass: 'text-amber-500'   };
        default:         return { from: 'from-muted/30',                           bar: 'bg-muted',       icon: CreditCard,    iconClass: 'text-muted-foreground' };
    }
});

const statusBadgeClass = computed(() => {
    switch (status.value) {
        case 'active':   return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800';
        case 'trial':    return 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border-blue-200 dark:border-blue-800';
        case 'past_due': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300 border-amber-200 dark:border-amber-800';
        case 'expired':  return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 border-red-200 dark:border-red-800';
        case 'pending':  return 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300 border-yellow-200 dark:border-yellow-800';
        default:         return 'bg-muted text-muted-foreground border-border';
    }
});

const badgeVariant = computed(() => props.subscription.status_variant);

// ── Formatters ─────────────────────────────────────────────────────────────────

function money(amount: number, currency = 'NGN') {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency, maximumFractionDigits: 0 }).format(amount);
}

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}
</script>

<template>
    <Card
        class="overflow-hidden rounded-2xl bg-linear-to-br to-background"
        :class="theme.from"
    >
        <!-- ── Card Header: icon · plan name · status badge · amount pill ── -->
        <CardHeader class="border-b bg-background/40 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border bg-background shadow-sm">
                        <component :is="theme.icon" class="h-5 w-5" :class="theme.iconClass" />
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <CardTitle class="text-2xl font-bold tracking-tight sm:text-3xl">
                            {{ subscription.plan?.name ?? 'No Plan' }}
                        </CardTitle>
                        <Badge :variant="badgeVariant" :class="statusBadgeClass">
                            {{ subscription.status_label }}
                        </Badge>
                    </div>
                </div>

                <!-- Amount pill (with optional auto-renew toggle inside) -->
                <div class="w-full sm:w-auto min-w-xs rounded-xl border bg-background/80 px-4 py-2.5 shadow-sm backdrop-blur-sm flex items-center justify-between gap-6">
                    <!-- Auto-renew toggle group -->
                    <div
                        v-if="canManage && !['cancelled', 'expired', 'pending'].includes(status)"
                        class="flex flex-col items-center gap-1.5"
                    >
                        <Switch
                            :id="`auto-renew-${subscription.id}`"
                            :model-value="subscription.auto_renew"
                            @update:model-value="emit('toggle-auto-renew', subscription)"
                        />
                        <label
                            :for="`auto-renew-${subscription.id}`"
                            class="text-[11px] uppercase tracking-wide text-muted-foreground cursor-pointer select-none"
                        >
                            Auto-renew
                        </label>
                    </div>

                    <!-- Amount group -->
                    <div class="text-right">
                        <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Amount</div>
                        <div class="text-xl font-bold">{{ money(subscription.amount, subscription.currency) }}</div>
                        <div class="mt-0.5 text-xs capitalize text-muted-foreground">{{ subscription.billing_cycle }} billing</div>
                    </div>
                </div>
            </div>
        </CardHeader>

        <!-- ── Card Content: school name · progress bar · data grid · notices ── -->
        <CardContent class="space-y-5 pt-5">
            <!-- School name -->
            <p class="text-sm text-muted-foreground">{{ schoolName }}</p>

            <!-- Progress bar -->
            <div v-if="!isExpired && !isCancelled && !isPending && totalDays > 0">
                <div class="flex mb-1.5 items-center justify-center sm:justify-between gap-4 text-xs text-muted-foreground">
                    <span class="hidden sm:flex items-center gap-1">
                        <CalendarDays class="h-3.5 w-3.5" />
                        {{ fmtDate(subscription.starts_at) }}
                    </span>
                    <span class="font-medium">
                        {{ daysRemaining }} day{{ daysRemaining !== 1 ? 's' : '' }} remaining
                        <span class="font-normal text-muted-foreground/70">of {{ totalDays }}</span>
                    </span>
                    <span class="hidden sm:flex items-center gap-1">
                        <CalendarDays class="h-3.5 w-3.5" />
                        {{ fmtDate(subscription.ends_at) }}
                    </span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-muted/60">
                    <div
                        class="h-full rounded-full transition-all duration-500"
                        :class="theme.bar"
                        :style="{ width: progressPct + '%' }"
                    />
                </div>
            </div>

            <!-- Data grid -->
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border bg-background/60 px-3 py-2.5">
                    <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Start Date</div>
                    <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.starts_at) }}</div>
                </div>
                <div class="rounded-lg border bg-background/60 px-3 py-2.5">
                    <div class="text-[11px] uppercase tracking-wide text-muted-foreground">
                        {{ isGrace ? 'Expired On' : 'End Date' }}
                    </div>
                    <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.ends_at) }}</div>
                </div>
                <div class="rounded-lg border bg-background/60 px-3 py-2.5">
                    <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Billing Cycle</div>
                    <div class="mt-0.5 text-sm font-semibold capitalize">{{ subscription.billing_cycle }}</div>
                </div>
                <div v-if="subscription.trial_ends_at" class="rounded-lg border bg-background/60 px-3 py-2.5">
                    <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Trial Ends</div>
                    <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.trial_ends_at) }}</div>
                </div>
            </div>

            <!-- Grace period warning -->
            <div
                v-if="isGrace"
                class="flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700/60 dark:bg-amber-900/20"
            >
                <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="text-sm">
                    <span class="font-semibold text-amber-800 dark:text-amber-300">Grace period active</span>
                    <span class="ml-1 text-amber-700 dark:text-amber-400">
                        — your subscription has expired but access continues.
                        <template v-if="graceEndsAt">
                            Access ends {{ fmtDate(subscription.grace_period_ends_at) }}
                            ({{ graceDaysRemaining }} day{{ graceDaysRemaining !== 1 ? 's' : '' }} left).
                        </template>
                        Renew or pay outstanding invoices to restore your subscription.
                    </span>
                </div>
            </div>

            <!-- Expired notice -->
            <div
                v-else-if="isExpired"
                class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 dark:border-red-800/60 dark:bg-red-900/20"
            >
                <XCircle class="mt-0.5 h-4 w-4 shrink-0 text-red-500" />
                <div class="text-sm text-red-700 dark:text-red-400">
                    <span class="font-semibold">Subscription expired.</span>
                    Renew your plan to restore access for your school.
                </div>
            </div>

            <!-- Pending payment notice -->
            <div
                v-if="isPending"
                class="flex items-center gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700/60 dark:bg-amber-900/20"
            >
                <Clock class="h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="flex flex-1 flex-wrap items-center justify-between gap-2 text-sm">
                    <div>
                        <span class="font-semibold text-amber-800 dark:text-amber-300">Awaiting payment</span>
                        <span class="ml-1 text-amber-700 dark:text-amber-400">
                            <template v-if="subscription.unpaid_invoice_amount">
                                — pay
                                <span class="font-bold">{{ money(subscription.unpaid_invoice_amount, subscription.unpaid_invoice_currency ?? 'NGN') }}</span>
                                to activate access.
                            </template>
                            <template v-else>— complete payment to activate your subscription.</template>
                        </span>
                    </div>
                    <Button
                        v-if="canManage && subscription.unpaid_invoice_id"
                        size="sm"
                        :disabled="paying"
                        class="shrink-0 bg-amber-600 hover:bg-amber-700 text-white"
                        @click="payNow"
                    >
                        <Loader2 v-if="paying" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                        <CreditCard v-else class="mr-1.5 h-3.5 w-3.5" />
                        Pay Now
                    </Button>
                </div>
            </div>

            <!-- Unpaid invoices notice (active/trial/past_due only) -->
            <div
                v-else-if="subscription.unpaid_invoices_count > 0"
                class="flex items-center gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700/60 dark:bg-amber-900/20"
            >
                <CreditCard class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="flex flex-1 flex-wrap items-center justify-between gap-2 text-sm">
                    <div>
                        <span class="font-semibold text-amber-800 dark:text-amber-300">
                            {{ subscription.unpaid_invoices_count }} unpaid invoice{{ subscription.unpaid_invoices_count > 1 ? 's' : '' }}
                        </span>
                        <span class="ml-1 text-amber-700 dark:text-amber-400">
                            <template v-if="subscription.unpaid_invoice_amount">
                                — 
                                <span class="font-medium">Please settle your outstanding balance </span>
                                <span class="font-bold">{{ money(subscription.unpaid_invoice_amount, subscription.unpaid_invoice_currency ?? 'NGN') }}</span>
                                <span class="font-meduim"> to avoid service interruption.</span>
                            </template>
                            <template v-else>— please settle your outstanding balance to avoid service interruption.</template>
                        </span>
                    </div>
                    <Button
                        v-if="canManage && subscription.unpaid_invoice_id"
                        size="sm"
                        :disabled="paying"
                        class="shrink-0 bg-amber-600 hover:bg-amber-700 text-white"
                        @click="payNow"
                    >
                        <Loader2 v-if="paying" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                        <CreditCard v-else class="mr-1.5 h-3.5 w-3.5" />
                        Pay Now
                    </Button>
                </div>
            </div>

            <!-- ── Pending upgrade panel (embedded inside active card) ── -->
            <div
                v-if="hasPendingUpgrade && pendingUpgrade"
                class="overflow-hidden rounded-xl border-2 border-violet-300 bg-linear-to-br from-violet-50 to-purple-50 dark:border-violet-700/60 dark:from-violet-950/20 dark:to-purple-950/20"
            >
                <!-- Header bar -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-violet-200 bg-violet-100/60 px-4 py-3 dark:border-violet-700/40 dark:bg-violet-900/20">
                    <div class="flex items-center gap-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-200 dark:bg-violet-800/60">
                            <TrendingUp class="h-3.5 w-3.5 text-violet-700 dark:text-violet-300" />
                        </div>
                        <span class="text-sm font-semibold text-violet-800 dark:text-violet-300">Plan upgrade pending payment</span>
                    </div>
                    <div
                        v-if="pendingDueInHours !== null"
                        class="flex items-center gap-1.5 rounded-full bg-violet-200 px-2.5 py-1 text-xs font-semibold text-violet-800 dark:bg-violet-800/60 dark:text-violet-300"
                    >
                        <Clock class="h-3 w-3" />
                        <template v-if="pendingDueInHours === 0">Overdue — pay now to avoid cancellation</template>
                        <template v-else>Expires in {{ pendingDueInHours }}h</template>
                    </div>
                </div>

                <!-- Body -->
                <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-4">
                    <!-- Plan details -->
                    <div class="flex items-center gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs uppercase tracking-wide text-muted-foreground">Upgrading to</span>
                                <ArrowRight class="h-3 w-3 text-muted-foreground" />
                            </div>
                            <div class="mt-0.5 text-lg font-bold text-violet-900 dark:text-violet-100">
                                {{ pendingUpgrade.plan?.name ?? 'New Plan' }}
                            </div>
                            <div class="text-xs capitalize text-muted-foreground">{{ pendingUpgrade.billing_cycle }} billing</div>
                        </div>
                    </div>

                    <!-- Amount + Pay button -->
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Due</div>
                            <div class="text-xl font-bold text-violet-900 dark:text-violet-100">
                                {{ money(pendingUpgrade.unpaid_invoice_amount ?? pendingUpgrade.amount, pendingUpgrade.unpaid_invoice_currency ?? pendingUpgrade.currency) }}
                            </div>
                        </div>

                        <Button
                            v-if="canManage && pendingUpgrade.unpaid_invoice_id"
                            :disabled="payingPending"
                            class="gap-1.5 bg-violet-600 hover:bg-violet-700 text-white shadow-sm"
                            @click="payPendingNow"
                        >
                            <Loader2 v-if="payingPending" class="h-4 w-4 animate-spin" />
                            <CreditCard v-else class="h-4 w-4" />
                            Pay &amp; Upgrade
                        </Button>
                    </div>
                </div>
            </div>

        </CardContent>

        <!-- ── Card Footer: action buttons · nav links ── -->
        <CardFooter class="flex flex-wrap items-center gap-2.5 border-t bg-muted/20 py-4">
            <div class="w-full sm:w-auto mr-auto flex items-center gap-2">
                <Button
                    v-if="canRenew"
                    class="flex-1 gap-1.5"
                    @click="emit('renew', subscription)"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    Renew Now
                </Button>
                <Button
                    v-if="canManage && !isPending && !hasPendingUpgrade"
                    variant="outline"
                    class="flex-1 gap-1.5"
                    as-child
                >
                    <Link href="/subscription-management/plans">
                        <TrendingUp class="h-3.5 w-3.5" />
                        Upgrade Plan
                    </Link>
                </Button>
            </div>

            <div class="w-full sm:w-auto ml-auto flex items-center gap-4">
                <Button variant="ghost" class="flex-1 gap-1.5 text-muted-foreground" as-child>
                    <Link href="/subscription-management/plans">
                        <CreditCard class="h-3.5 w-3.5" />
                        Plans
                    </Link>
                </Button>
                <Button variant="ghost" class="flex-1 gap-1.5 text-muted-foreground" as-child>
                    <Link href="/subscription-management/invoices">
                        <FileText class="h-3.5 w-3.5" />
                        Invoices
                        <span
                            v-if="subscription.unpaid_invoices_count > 0"
                            class="ml-1 flex h-4 w-4 items-center justify-center rounded-full bg-destructive text-[10px] font-bold text-destructive-foreground"
                        >
                            {{ subscription.unpaid_invoices_count }}
                        </span>
                    </Link>
                </Button>
            </div>
        </CardFooter>
    </Card>
</template>
