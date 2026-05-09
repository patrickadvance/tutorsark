<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import * as paymentsRoute from '@/routes/staff/staff/payments';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

// ─── Types ───────────────────────────────────────────────────────────────────

interface PaymentDetail {
    id: number;
    reference: string | null;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    amount: number;
    currency: string;
    channel: string | null;
    paid_at: string | null;
    paystack_data: Record<string, unknown> | null;
    created_at: string;
    created_by: string | null;
    invoice: {
        id: number;
        invoice_number: string;
        status: string;
        status_label: string;
        status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
        subtotal: number;
        discount: number;
        total: number;
        currency: string;
        charge_type_label: string;
        due_date: string | null;
        paid_at: string | null;
    } | null;
    school: { id: number | null; name: string } | null;
    subscription: { id: number; uuid: string; plan: string } | null;
}

const props = defineProps<{ payment: PaymentDetail }>();

// ─── Helpers ─────────────────────────────────────────────────────────────────

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function fmtDateTime(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' });
}

function fmtAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

const paystackMeta = computed(() => {
    const d = props.payment.paystack_data;
    if (!d) return [];
    const keys: Array<[string, string]> = [
        ['authorization.card_type',    'Card Type'],
        ['authorization.bank',         'Bank'],
        ['authorization.last4',        'Card Last 4'],
        ['authorization.exp_month',    'Exp Month'],
        ['authorization.exp_year',     'Exp Year'],
        ['authorization.country_code', 'Country'],
        ['ip_address',                 'IP Address'],
        ['fees_split',                 'Fees Split'],
        ['fees',                       'Paystack Fees (kobo)'],
    ];
    return keys
        .map(([path, label]) => {
            const val = path.split('.').reduce<unknown>((obj, k) => {
                if (obj && typeof obj === 'object') return (obj as Record<string, unknown>)[k];
                return undefined;
            }, d);
            return val !== undefined && val !== null ? { label, value: String(val) } : null;
        })
        .filter(Boolean) as { label: string; value: string }[];
});

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: 'Payments', href: '//staff.tutorsark.test/payments' },
    { title: `Payment #${props.payment.id}`, href: '#' },
]);
</script>

<template>
    <StaffLayout :title="`Payment #${payment.id}`" :breadcrumbs="breadcrumbs">
        <Head :title="`Payment #${payment.id}`" />

        <div class="space-y-6">

            <!-- ── Hero ───────────────────────────────────────────────────── -->
            <Card>
                <CardContent class="pt-6 pb-0">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge :variant="payment.status_variant" class="uppercase tracking-wider text-xs px-2.5">
                                    {{ payment.status_label }}
                                </Badge>
                                <Badge v-if="payment.channel" variant="secondary" class="capitalize">
                                    {{ payment.channel }}
                                </Badge>
                            </div>
                            <p class="text-sm font-medium">{{ payment.school?.name ?? '—' }}</p>
                            <p class="font-mono text-3xl font-bold tracking-tight">
                                {{ fmtAmount(payment.amount, payment.currency) }}
                            </p>
                            <p v-if="payment.reference" class="text-xs text-muted-foreground font-mono select-all">
                                {{ payment.reference }}
                            </p>
                        </div>

                        <Button variant="outline" size="sm" as-child>
                            <Link :href="paymentsRoute.index.url()">← All Payments</Link>
                        </Button>
                    </div>

                    <!-- Stat strip -->
                    <div class="mt-6 -mx-6 border-t grid grid-cols-2 sm:grid-cols-4 divide-x">
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Amount</p>
                            <p class="text-2xl font-bold mt-1 font-mono">{{ fmtAmount(payment.amount, payment.currency) }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Channel</p>
                            <p class="text-sm font-semibold mt-1 capitalize">{{ payment.channel ?? '—' }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Paid At</p>
                            <p class="text-sm font-semibold mt-1">{{ fmtDateTime(payment.paid_at) }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Recorded</p>
                            <p class="text-sm font-semibold mt-1">{{ fmtDateTime(payment.created_at) }}</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-6 lg:grid-cols-3">

                <!-- ── Payment Details ─────────────────────────────────── -->
                <div class="lg:col-span-2 space-y-6">
                    <Card>
                        <CardHeader><CardTitle class="text-base">Payment Details</CardTitle></CardHeader>
                        <CardContent>
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                                <div>
                                    <dt class="text-muted-foreground">Status</dt>
                                    <dd class="mt-0.5">
                                        <Badge :variant="payment.status_variant">{{ payment.status_label }}</Badge>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Amount</dt>
                                    <dd class="font-mono font-semibold mt-0.5">{{ fmtAmount(payment.amount, payment.currency) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Channel</dt>
                                    <dd class="capitalize font-medium mt-0.5">{{ payment.channel ?? '—' }}</dd>
                                </div>
                                <div v-if="payment.reference">
                                    <dt class="text-muted-foreground">Reference</dt>
                                    <dd class="font-mono text-xs mt-0.5 select-all">{{ payment.reference }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Paid At</dt>
                                    <dd class="font-medium mt-0.5">{{ fmtDateTime(payment.paid_at) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Recorded At</dt>
                                    <dd class="font-medium mt-0.5">{{ fmtDateTime(payment.created_at) }}</dd>
                                </div>
                                <div v-if="payment.created_by">
                                    <dt class="text-muted-foreground">Recorded By</dt>
                                    <dd class="font-medium mt-0.5">{{ payment.created_by }}</dd>
                                </div>
                                <div v-if="payment.school">
                                    <dt class="text-muted-foreground">School</dt>
                                    <dd class="font-medium mt-0.5">{{ payment.school.name }}</dd>
                                </div>
                            </dl>
                        </CardContent>
                    </Card>

                    <!-- Paystack Metadata -->
                    <Card v-if="paystackMeta.length">
                        <CardHeader><CardTitle class="text-base">Payment Provider Data</CardTitle></CardHeader>
                        <CardContent>
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                                <div v-for="item in paystackMeta" :key="item.label">
                                    <dt class="text-muted-foreground">{{ item.label }}</dt>
                                    <dd class="font-medium mt-0.5">{{ item.value }}</dd>
                                </div>
                            </dl>
                        </CardContent>
                    </Card>
                </div>

                <!-- ── Invoice Sidebar ─────────────────────────────────── -->
                <div class="space-y-6">
                    <Card v-if="payment.invoice">
                        <CardHeader><CardTitle class="text-base">Invoice</CardTitle></CardHeader>
                        <CardContent class="space-y-4">
                            <div class="flex items-center justify-between">
                                <Link
                                    :href="invoicesRoute.show.url({ invoice: payment.invoice.id })"
                                    class="font-mono text-sm font-semibold hover:underline text-primary"
                                >
                                    {{ payment.invoice.invoice_number }}
                                </Link>
                                <Badge :variant="payment.invoice.status_variant">
                                    {{ payment.invoice.status_label }}
                                </Badge>
                            </div>

                            <dl class="space-y-3 text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-muted-foreground">Charge Type</dt>
                                    <dd class="font-medium">{{ payment.invoice.charge_type_label }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-muted-foreground">Subtotal</dt>
                                    <dd class="font-mono">{{ fmtAmount(payment.invoice.subtotal, payment.invoice.currency) }}</dd>
                                </div>
                                <div v-if="payment.invoice.discount > 0" class="flex justify-between">
                                    <dt class="text-muted-foreground">Discount</dt>
                                    <dd class="font-mono text-muted-foreground">
                                        − {{ fmtAmount(payment.invoice.discount, payment.invoice.currency) }}
                                    </dd>
                                </div>
                                <div class="flex justify-between border-t pt-2">
                                    <dt class="font-semibold">Total</dt>
                                    <dd class="font-mono font-bold">{{ fmtAmount(payment.invoice.total, payment.invoice.currency) }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-muted-foreground">Due Date</dt>
                                    <dd>{{ fmtDate(payment.invoice.due_date) }}</dd>
                                </div>
                                <div v-if="payment.invoice.paid_at" class="flex justify-between">
                                    <dt class="text-muted-foreground">Paid On</dt>
                                    <dd>{{ fmtDate(payment.invoice.paid_at) }}</dd>
                                </div>
                            </dl>

                            <Button variant="outline" size="sm" class="w-full" as-child>
                                <Link :href="invoicesRoute.show.url({ invoice: payment.invoice.id })">
                                    View Invoice
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>

                    <Card v-if="payment.subscription">
                        <CardHeader><CardTitle class="text-base">Subscription</CardTitle></CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Plan</dt>
                                <dd class="font-medium">{{ payment.subscription.plan }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground text-xs mb-1">UUID</dt>
                                <dd>
                                    <Link
                                        :href="subscriptionsRoute.show.url({ subscription: payment.subscription.id })"
                                        class="font-mono text-xs hover:underline text-primary select-all"
                                    >
                                        {{ payment.subscription.uuid }}
                                    </Link>
                                </dd>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

        </div>
    </StaffLayout>
</template>
