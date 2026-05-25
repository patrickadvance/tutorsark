<template>
    <SchoolLayout container :title="`Invoice — ${invoice.enrollment?.user?.name ?? 'Transport'}`" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ─── Hero ──────────────────────────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>
            <div class="relative px-5 py-5 sm:px-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                            <Receipt class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-lg font-semibold">Transport Invoice</span>
                                <Badge :variant="invoiceStatusVariant as any" class="text-xs">
                                    {{ invoiceStatusLabel }}
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-sm text-muted-foreground">
                                {{ invoice.enrollment?.schedule?.transport_route?.name ?? '—' }}
                                <template v-if="invoice.enrollment?.schedule?.transport_route?.code">
                                    · <span class="font-mono">{{ invoice.enrollment.schedule.transport_route.code }}</span>
                                </template>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ invoice.enrollment?.schedule?.academic_session?.name }}
                                <template v-if="invoice.enrollment?.schedule?.term?.name"> · {{ invoice.enrollment.schedule.term.name }}</template>
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="text-2xl font-bold">{{ formatAmount(invoice.amount) }}</div>
                        <div v-if="invoice.due_date" class="text-xs text-muted-foreground">
                            Due: {{ fmtDate(invoice.due_date) }}
                        </div>
                        <Button
                            v-if="canRecordPayment && invoice.status !== 'cancelled'"
                            size="sm"
                            class="mt-2"
                            @click="openPaymentDialog"
                        >
                            <CreditCard class="mr-1.5 h-3.5 w-3.5" />
                            Record Payment
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2">

            <!-- ─── Enrollment details ─────────────────────────────────────────── -->
            <Card>
                <CardHeader><CardTitle class="text-base">Enrollment</CardTitle></CardHeader>
                <CardContent class="space-y-3">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt class="text-muted-foreground">Person</dt>
                        <dd class="font-medium">
                            {{ invoice.enrollment?.user?.name ?? '—' }}
                            <span class="block text-xs font-normal text-muted-foreground">{{ invoice.enrollment?.user?.email }}</span>
                        </dd>

                        <dt class="text-muted-foreground">Schedule Type</dt>
                        <dd>
                            <Badge :variant="(getTypeOption(invoice.enrollment?.schedule_type)?.variant ?? 'secondary') as any" class="text-xs">
                                {{ getTypeOption(invoice.enrollment?.schedule_type)?.label ?? invoice.enrollment?.schedule_type ?? '—' }}
                            </Badge>
                        </dd>

                        <dt class="text-muted-foreground">Enrollment Status</dt>
                        <dd>
                            <Badge :variant="(getEnrollmentStatusOption(invoice.enrollment?.status)?.variant ?? 'secondary') as any" class="text-xs">
                                {{ getEnrollmentStatusOption(invoice.enrollment?.status)?.label ?? invoice.enrollment?.status ?? '—' }}
                            </Badge>
                        </dd>

                        <dt class="text-muted-foreground">Enrolled By</dt>
                        <dd class="text-sm">{{ invoice.enrollment?.enrolled_by?.name ?? '—' }}</dd>

                        <template v-if="invoice.enrollment?.pickup_address">
                            <dt class="text-muted-foreground">Pickup Address</dt>
                            <dd class="text-sm">
                                {{ invoice.enrollment.pickup_address.address }}
                                <span v-if="invoice.enrollment.pickup_address.city" class="block text-xs text-muted-foreground">
                                    {{ [invoice.enrollment.pickup_address.city, invoice.enrollment.pickup_address.state].filter(Boolean).join(', ') }}
                                </span>
                            </dd>
                        </template>
                    </dl>

                    <div class="mt-2 pt-2 border-t">
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="scheduleEnrollmentsIndex.url(invoice.enrollment?.schedule ?? '')">
                                <Users class="mr-1.5 h-3.5 w-3.5" />
                                View Schedule Enrollments
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- ─── Invoice details ────────────────────────────────────────────── -->
            <Card>
                <CardHeader><CardTitle class="text-base">Invoice Details</CardTitle></CardHeader>
                <CardContent>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt class="text-muted-foreground">Amount</dt>
                        <dd class="font-bold text-base">{{ formatAmount(invoice.amount) }}</dd>

                        <dt class="text-muted-foreground">Status</dt>
                        <dd>
                            <Badge :variant="invoiceStatusVariant as any" class="text-xs">
                                {{ invoiceStatusLabel }}
                            </Badge>
                        </dd>

                        <dt class="text-muted-foreground">Due Date</dt>
                        <dd>{{ invoice.due_date ? fmtDate(invoice.due_date) : '—' }}</dd>

                        <dt class="text-muted-foreground">Created</dt>
                        <dd class="text-muted-foreground">{{ invoice.created_at ? fmtDate(invoice.created_at) : '—' }}</dd>
                    </dl>
                </CardContent>
            </Card>

        </div>

        <!-- ─── Payments ──────────────────────────────────────────────────────── -->
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Payments</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <div v-if="!invoice.payments?.length" class="py-10 text-center">
                    <p class="text-sm text-muted-foreground">No payments recorded yet.</p>
                </div>
                <Table v-else>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Reference</TableHead>
                            <TableHead>Channel</TableHead>
                            <TableHead>Amount</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Date</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="p in invoice.payments" :key="p.id">
                            <TableCell class="font-mono text-xs">{{ p.reference_number ?? '—' }}</TableCell>
                            <TableCell class="capitalize text-sm">{{ p.channel ?? '—' }}</TableCell>
                            <TableCell class="font-medium">{{ formatAmount(p.amount) }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary" class="text-xs capitalize">{{ p.status }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ p.paid_at ? fmtDate(p.paid_at) : '—' }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

    </SchoolLayout>

    <!-- ─── Record Payment Dialog ─────────────────────────────────────────── -->
    <Dialog v-model:open="paymentDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Record Payment</DialogTitle>
                <DialogDescription>
                    Record a payment for {{ invoice.enrollment?.user?.name ?? 'this invoice' }}.
                    Invoice total: <strong>{{ formatAmount(invoice.amount) }}</strong>
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitPayment" class="min-w-0 space-y-4">
                <div class="space-y-1.5">
                    <Label for="pay-amount">Amount <span class="text-destructive">*</span></Label>
                    <Input
                        id="pay-amount"
                        v-model="paymentForm.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        placeholder="0.00"
                    />
                    <p v-if="paymentForm.errors.amount" class="text-xs text-destructive">{{ paymentForm.errors.amount }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label>Payment Channel <span class="text-destructive">*</span></Label>
                    <Select :model-value="paymentForm.channel" @update:model-value="(v) => (paymentForm.channel = String(v ?? ''))">
                        <SelectTrigger>
                            <SelectValue placeholder="Select channel" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="m in paymentMethods" :key="m.value" :value="m.value">
                                {{ m.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.channel" class="text-xs text-destructive">{{ paymentForm.errors.channel }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label>Bank Account <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="paymentForm.bank_account_id ? String(paymentForm.bank_account_id) : ''"
                        @update:model-value="(v) => (paymentForm.bank_account_id = v ? Number(v) : '')"
                    >
                        <SelectTrigger>
                            <SelectValue placeholder="Select account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="a in bankAccounts" :key="a.id" :value="String(a.id)">
                                {{ a.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.bank_account_id" class="text-xs text-destructive">{{ paymentForm.errors.bank_account_id }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="pay-date">Payment Date <span class="text-destructive">*</span></Label>
                    <Input id="pay-date" v-model="paymentForm.paid_at" type="datetime-local" :max="nowDateTime" />
                    <p v-if="paymentForm.errors.paid_at" class="text-xs text-destructive">{{ paymentForm.errors.paid_at }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="pay-ref">Reference Number <span class="text-destructive">*</span></Label>
                    <Input id="pay-ref" v-model="paymentForm.reference_number" placeholder="e.g. Bank teller / POS ref" />
                    <p v-if="paymentForm.errors.reference_number" class="text-xs text-destructive">{{ paymentForm.errors.reference_number }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="pay-notes">Notes</Label>
                    <Textarea id="pay-notes" v-model="paymentForm.notes" placeholder="Optional notes…" :rows="2" class="resize-none" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" :disabled="paymentForm.processing" @click="paymentDialog = false">Cancel</Button>
                    <Button
                        type="submit"
                        :disabled="paymentForm.processing || !paymentForm.channel || !paymentForm.paid_at || !paymentForm.bank_account_id || !paymentForm.reference_number"
                    >
                        {{ paymentForm.processing ? 'Saving…' : 'Record Payment' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as scheduleEnrollmentsIndex } from '@/routes/school/transport-management/enrollments';
import { index as invoicesIndex } from '@/routes/school/transport-management/transport-invoices';
import { store as paymentsStore } from '@/routes/school/transport-management/transport-invoices/payments';
import type { BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { CreditCard, Receipt, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface StatusOption { value: string; label: string; variant?: string }

interface PaymentRow {
    id: number;
    amount: string | number;
    status: string;
    channel?: string | null;
    reference_number?: string | null;
    paid_at?: string | null;
}

interface InvoiceDetail {
    uuid: string;
    amount: string | number;
    status: string;
    due_date?: string | null;
    created_at?: string | null;
    payments?: PaymentRow[];
    enrollment?: {
        uuid: string;
        status: string;
        schedule_type?: string | null;
        pickup_address?: { address: string; city?: string; state?: string } | null;
        user?: { name: string; email: string } | null;
        enrolled_by?: { name: string } | null;
        schedule?: {
            uuid: string;
            transport_route?: { name: string; code?: string | null } | null;
            term?: { uuid: string; name: string } | null;
            academic_session?: { name: string } | null;
        } | null;
    } | null;
}

interface Props {
    invoice: InvoiceDetail;
    invoiceStatuses: StatusOption[];
    enrollmentStatuses: StatusOption[];
    scheduleTypes: StatusOption[];
    bankAccounts: { id: number; label: string }[];
    paymentMethods: StatusOption[];
    canRecordPayment: boolean;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport Invoices', href: invoicesIndex.url() },
    { title: props.invoice.enrollment?.user?.name ?? 'Invoice', href: '#' },
];

// ─── Payment dialog ───────────────────────────────────────────────────────────
const paymentDialog = ref(false);

const paymentForm = useForm({
    amount:           '',
    channel:          '',
    paid_at:          '',
    bank_account_id:  '' as number | '',
    reference_number: '',
    notes:            '',
});

const nowDateTime = computed(() => new Date().toISOString().slice(0, 16));

const openPaymentDialog = () => {
    paymentForm.reset();
    paymentForm.clearErrors();
    paymentDialog.value = true;
};

const submitPayment = () => {
    paymentForm.post(paymentsStore.url(props.invoice), {
        preserveScroll: true,
        onSuccess: () => { paymentDialog.value = false; },
    });
};

// ─── Computed ─────────────────────────────────────────────────────────────────
const invoiceStatusOption  = computed(() => props.invoiceStatuses.find((s) => s.value === props.invoice.status));
const invoiceStatusLabel   = computed(() => invoiceStatusOption.value?.label ?? props.invoice.status);
const invoiceStatusVariant = computed(() => invoiceStatusOption.value?.variant ?? 'secondary');

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getTypeOption = (v?: string | null) =>
    v ? props.scheduleTypes.find((s) => s.value === v) : undefined;

const getEnrollmentStatusOption = (v?: string | null) =>
    props.enrollmentStatuses.find((s) => s.value === v);

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));

const fmtDate = (d: string) =>
    new Date(d).toLocaleDateString('en-NG', { day: '2-digit', month: 'short', year: 'numeric' });
</script>
