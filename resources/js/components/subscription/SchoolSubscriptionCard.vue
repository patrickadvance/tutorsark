<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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

const isGrace     = computed(() => status.value === 'grace');
const isExpired   = computed(() => status.value === 'expired');
const isCancelled = computed(() => status.value === 'cancelled');
const isPending   = computed(() => status.value === 'pending');

const canRenew = computed(() =>
    props.canManage
    && ['grace', 'expired'].includes(status.value),
);

const hasPendingUpgrade = computed(() =>
    !!props.pendingUpgrade
    && props.pendingUpgrade.status === 'pending'
    && props.pendingUpgrade.plan?.id !== props.subscription.plan?.id,
);

/** Same plan pending payment after grace/expired — this is a renewal, not an upgrade */
const hasPendingRenewal = computed(() =>
    !!props.pendingUpgrade
    && props.pendingUpgrade.status === 'pending'
    && props.pendingUpgrade.plan?.id === props.subscription.plan?.id,
);

/** Hours until the pending invoice is due (0 = overdue) */
const pendingDueInHours = computed(() => {
    if (!props.pendingUpgrade?.unpaid_invoice_due_date) return null;
    const diff = new Date(props.pendingUpgrade.unpaid_invoice_due_date).getTime() - now.getTime();
    return Math.max(0, Math.round(diff / 3_600_000));
});

// ── Consolidated invoice payment alert ────────────────────────────────────────

const paymentAlert = computed(() => {
    const amber = {
        alertClass: 'border-amber-300 bg-amber-50 dark:border-amber-700/60 dark:bg-amber-900/20 [&>svg]:text-amber-600 dark:[&>svg]:text-amber-400',
        titleClass: 'text-amber-800 dark:text-amber-300',
        descClass:  'text-amber-700 dark:text-amber-400',
        btnClass:   'shrink-0 bg-amber-600 hover:bg-amber-700 text-white',
    } as const;

    if (hasPendingRenewal.value && props.pendingUpgrade) {
        const pu = props.pendingUpgrade;
        return {
            alertClass: 'border-emerald-300 bg-emerald-50 dark:border-emerald-700/60 dark:bg-emerald-900/20 [&>svg]:text-emerald-600 dark:[&>svg]:text-emerald-400',
            titleClass: 'text-emerald-800 dark:text-emerald-300',
            descClass:  'text-emerald-700 dark:text-emerald-400',
            btnClass:   'shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white',
            icon:       RefreshCw,
            btnIcon:    RefreshCw,
            title:      'Renewal payment pending',
            amount:     pu.unpaid_invoice_amount ?? pu.amount,
            currency:   pu.unpaid_invoice_currency ?? pu.currency,
            suffix:     `to renew your ${pu.plan?.name ?? 'current'} plan (${pu.billing_cycle} billing)`,
            invoiceId:  pu.unpaid_invoice_id,
            loading:    payingPending.value,
            onPay:      payPendingNow,
            btnLabel:   'Pay Now',
            dueHours:   pendingDueInHours.value,
        };
    }

    if (isPending.value) {
        return {
            ...amber,
            icon:      Clock,
            btnIcon:   CreditCard,
            title:     'Awaiting payment',
            amount:    props.subscription.unpaid_invoice_amount,
            currency:  props.subscription.unpaid_invoice_currency ?? 'NGN',
            suffix:    'to activate access',
            invoiceId: props.subscription.unpaid_invoice_id,
            loading:   paying.value,
            onPay:     payNow,
            btnLabel:  'Pay Now',
            dueHours:  null as number | null,
        };
    }

    if (props.subscription.unpaid_invoices_count > 0) {
        const n = props.subscription.unpaid_invoices_count;
        return {
            ...amber,
            icon:      CreditCard,
            btnIcon:   CreditCard,
            title:     `${n} unpaid invoice${n > 1 ? 's' : ''}`,
            amount:    props.subscription.unpaid_invoice_amount,
            currency:  props.subscription.unpaid_invoice_currency ?? 'NGN',
            suffix:    'to avoid service interruption',
            invoiceId: props.subscription.unpaid_invoice_id,
            loading:   paying.value,
            onPay:     payNow,
            btnLabel:  'Pay Now',
            dueHours:  null as number | null,
        };
    }

    return null;
});

// ── Theming by status ─────────────────────────────────────────────────────────

const theme = computed(() => {
    switch (status.value) {
        case 'active':   return { from: 'from-emerald-50 dark:from-emerald-950/20', bar: 'bg-emerald-500', icon: CheckCircle2, iconClass: 'text-emerald-500' };
        case 'trial':    return { from: 'from-blue-50 dark:from-blue-950/20',     bar: 'bg-blue-500',    icon: Timer,         iconClass: 'text-blue-500'    };
        case 'grace':    return { from: 'from-amber-50 dark:from-amber-950/20',   bar: 'bg-amber-400',   icon: ShieldAlert,   iconClass: 'text-amber-500'   };
        case 'expired':  return { from: 'from-red-50 dark:from-red-950/20',       bar: 'bg-red-400',     icon: XCircle,       iconClass: 'text-red-500'     };
        case 'pending':  return { from: 'from-amber-50 dark:from-amber-950/20',   bar: 'bg-amber-400',   icon: Clock,         iconClass: 'text-amber-500'   };
        default:         return { from: 'from-muted/30',                           bar: 'bg-muted',       icon: CreditCard,    iconClass: 'text-muted-foreground' };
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
                        <Badge :variant="badgeVariant">
                            {{ subscription.status_label }}
                        </Badge>
                    </div>
                </div>

                <!-- Amount pill (with optional auto-renew toggle inside) -->
                <Card class="w-full sm:w-auto min-w-60 bg-background/80 shadow-sm backdrop-blur-sm">
                <CardContent class="flex items-center justify-between gap-6 px-4 py-2.5">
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
                </CardContent>
                </Card>
            </div>
        </CardHeader>

        <!-- ── Card Content: school name · progress bar · data grid · notices ── -->
        <CardContent class="space-y-5 pt-5">
            <!-- School name -->
            <p class="text-muted-foreground text-center font-semibold">{{ schoolName }}</p>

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
                <Card class="bg-background/60">
                    <CardContent class="px-3 py-2.5">
                        <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Start Date</div>
                        <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.starts_at) }}</div>
                    </CardContent>
                </Card>
                <Card class="bg-background/60">
                    <CardContent class="px-3 py-2.5">
                        <div class="text-[11px] uppercase tracking-wide text-muted-foreground">
                            {{ isGrace ? 'Expired On' : 'End Date' }}
                        </div>
                        <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.ends_at) }}</div>
                    </CardContent>
                </Card>
                <Card class="bg-background/60">
                    <CardContent class="px-3 py-2.5">
                        <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Billing Cycle</div>
                        <div class="mt-0.5 text-sm font-semibold capitalize">{{ subscription.billing_cycle }}</div>
                    </CardContent>
                </Card>
                <Card v-if="subscription.trial_ends_at" class="bg-background/60">
                    <CardContent class="px-3 py-2.5">
                        <div class="text-[11px] uppercase tracking-wide text-muted-foreground">Trial Ends</div>
                        <div class="mt-0.5 text-sm font-semibold">{{ fmtDate(subscription.trial_ends_at) }}</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Grace period warning -->
            <Alert
                v-if="isGrace"
                class="border-amber-300 bg-amber-50 dark:border-amber-700/60 dark:bg-amber-900/20 [&>svg]:text-amber-600 dark:[&>svg]:text-amber-400"
            >
                <ShieldAlert class="h-4 w-4" />
                <AlertTitle class="text-amber-800 dark:text-amber-300">Grace period active</AlertTitle>
                <AlertDescription class="text-amber-700 dark:text-amber-400">
                    Your subscription has expired but access continues.
                    <template v-if="graceEndsAt">
                        Access ends {{ fmtDate(subscription.grace_period_ends_at) }}
                        ({{ graceDaysRemaining }} day{{ graceDaysRemaining !== 1 ? 's' : '' }} left).
                    </template>
                    Renew or pay outstanding invoices to restore your subscription.
                </AlertDescription>
            </Alert>

            <!-- Expired notice -->
            <Alert
                v-else-if="isExpired"
                variant="destructive"
            >
                <XCircle class="h-4 w-4" />
                <AlertTitle>Subscription expired</AlertTitle>
                <AlertDescription>Renew your plan to restore access for your school.</AlertDescription>
            </Alert>

            <!-- Invoice payment alert: awaiting activation / unpaid invoices / renewal -->
            <!-- Upgrade is handled separately below as its own prominent card -->
            <Alert
                v-if="paymentAlert"
                :class="paymentAlert.alertClass"
            >
                <component :is="paymentAlert.icon" class="h-4 w-4" />
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <AlertTitle :class="paymentAlert.titleClass">{{ paymentAlert.title }}</AlertTitle>
                        <AlertDescription :class="paymentAlert.descClass">
                            <template v-if="paymentAlert.amount">
                                Pay <span class="font-bold">{{ money(paymentAlert.amount, paymentAlert.currency) }}</span>
                                {{ paymentAlert.suffix }}.
                            </template>
                            <template v-else>Complete payment {{ paymentAlert.suffix }}.</template>
                            <template v-if="paymentAlert.dueHours === 0"> Invoice is overdue.</template>
                            <template v-else-if="paymentAlert.dueHours !== null"> Expires in {{ paymentAlert.dueHours }}h.</template>
                        </AlertDescription>
                    </div>
                    <Button
                        v-if="canManage && paymentAlert.invoiceId"
                        size="sm"
                        :disabled="paymentAlert.loading"
                        :class="paymentAlert.btnClass"
                        @click="paymentAlert.onPay()"
                    >
                        <Loader2 v-if="paymentAlert.loading" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                        <component v-else :is="paymentAlert.btnIcon" class="mr-1.5 h-3.5 w-3.5" />
                        {{ paymentAlert.btnLabel }}
                    </Button>
                </div>
            </Alert>

            <!-- ── Pending upgrade panel (embedded inside active card) ── -->
            <Card
                v-if="hasPendingUpgrade && pendingUpgrade"
                class="overflow-hidden border-2 border-violet-300 bg-linear-to-br from-violet-50 to-purple-50 dark:border-violet-700/60 dark:from-violet-950/20 dark:to-purple-950/20"
            >
                <!-- Header bar -->
                <CardHeader class="flex flex-wrap flex-row items-center justify-between gap-3 space-y-0 border-b border-violet-200 bg-violet-100/60 px-4 py-3 dark:border-violet-700/40 dark:bg-violet-900/20">
                    <div class="flex items-center gap-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-200 dark:bg-violet-800/60">
                            <TrendingUp class="h-3.5 w-3.5 text-violet-700 dark:text-violet-300" />
                        </div>
                        <span class="text-sm font-semibold text-violet-800 dark:text-violet-300">Plan upgrade pending payment</span>
                    </div>
                    <Badge
                        v-if="pendingDueInHours !== null"
                        class="gap-1.5 bg-violet-200 text-violet-800 border-transparent dark:bg-violet-800/60 dark:text-violet-300"
                    >
                        <Clock class="h-3 w-3" />
                        <template v-if="pendingDueInHours === 0">Overdue — pay now to avoid cancellation</template>
                        <template v-else>Expires in {{ pendingDueInHours }}h</template>
                    </Badge>
                </CardHeader>

                <!-- Body -->
                <CardContent class="flex flex-wrap items-center justify-between gap-4 px-4 py-4">
                    <!-- Plan details -->
                    <div class="w-full sm:w-auto flex justify-between items-center gap-3">
                        <div class="text-xs uppercase tracking-wide text-muted-foreground font-semibold">
                            Upgrading to
                        </div>

                        <ArrowRight class="h-3 w-3 text-muted-foreground" />
                            
                        <div class="text-right">
                            <div class="mt-0.5 text-lg font-bold text-violet-900 dark:text-violet-100">
                                {{ pendingUpgrade.plan?.name ?? 'New Plan' }}
                            </div>
                            <div class="text-xs capitalize text-muted-foreground">{{ pendingUpgrade.billing_cycle }} billing</div>
                        </div>
                    </div>

                    <!-- Amount + Pay button -->
                    <div class="w-full sm:w-auto flex flex-col sm:flex-row items-center gap-4">
                        <div class="w-full sm:w-auto flex sm:flex-col items-center sm:items-end justify-between gap-x-1.5">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground font-semibold">Due</div>
                            <div class="text-xl font-bold text-violet-900 dark:text-violet-100">
                                {{ money(pendingUpgrade.unpaid_invoice_amount ?? pendingUpgrade.amount, pendingUpgrade.unpaid_invoice_currency ?? pendingUpgrade.currency) }}
                            </div>
                        </div>

                        <Button
                            v-if="canManage && pendingUpgrade.unpaid_invoice_id"
                            :disabled="payingPending"
                            class="w-full sm:w-auto gap-1.5 bg-violet-600 hover:bg-violet-700 text-white shadow-sm"
                            @click="payPendingNow"
                        >
                            <Loader2 v-if="payingPending" class="h-4 w-4 animate-spin" />
                            <CreditCard v-else class="h-4 w-4" />
                            Pay &amp; Upgrade
                        </Button>
                    </div>
                </CardContent>
            </Card>

        </CardContent>

        <!-- ── Card Footer: action buttons · nav links ── -->
        <CardFooter class="flex flex-wrap items-center gap-2.5 border-t bg-muted/20 py-4">
            <div class="w-full sm:w-auto mr-auto flex items-center gap-2">
                <Button
                    v-if="canRenew && !paymentAlert"
                    class="flex-1 gap-1.5"
                    @click="emit('renew', subscription)"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    Renew Now
                </Button>
                <Button
                    v-if="canManage && !isPending && !hasPendingUpgrade && !paymentAlert"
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
                        <Badge
                            v-if="subscription.unpaid_invoices_count > 0"
                            variant="destructive"
                            class="ml-1 h-4 w-4 rounded-full p-0 justify-center text-[10px]"
                        >
                            {{ subscription.unpaid_invoices_count }}
                        </Badge>
                    </Link>
                </Button>
            </div>
        </CardFooter>
    </Card>
</template>
