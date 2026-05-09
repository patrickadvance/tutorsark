<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import * as paymentsRoute from '@/routes/staff/staff/payments';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import {
    Dialog, DialogContent, DialogDescription, DialogFooter,
    DialogHeader, DialogTitle, DialogTrigger,
} from '@/components/ui/dialog';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { ExternalLink } from 'lucide-vue-next';

// ─── Types ───────────────────────────────────────────────────────────────────

interface Invoice {
    id: number;
    uuid: string;
    invoice_number: string;
    school: { id: number; name: string };
    subscription: { id: number; uuid: string; plan: string };
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    charge_type_label: string;
    academic_session_uuid: string | null;
    class_arms: number | null;
    subtotal: number;
    discount: number;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
    payment_method: string | null;
    payment_reference: string | null;
    notes: string | null;
    recorded_by: string | null;
    created_at: string;
    payments: {
        id: number;
        reference: string | null;
        status: string;
        status_label: string;
        status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
        amount: number;
        currency: string;
        channel: string | null;
        paid_at: string | null;
        created_at: string;
        created_by: string | null;
    }[];
}

const props = defineProps<{ invoice: Invoice }>();

// ─── Helpers ─────────────────────────────────────────────────────────────────

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function fmtAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

const isPending = computed(() => props.invoice.status === 'pending');

// ─── Give Discount dialog ─────────────────────────────────────────────────────

const discountOpen   = ref(false);
const discountAmount = ref<number | ''>(props.invoice.discount > 0 ? props.invoice.discount : '');
const discountError  = ref('');
const applyingDiscount = ref(false);

function submitDiscount() {
    const val = Number(discountAmount.value);
    if (!discountAmount.value || val <= 0) {
        discountError.value = 'Enter a discount amount greater than zero.';
        return;
    }
    if (val >= props.invoice.subtotal) {
        discountError.value = 'Discount cannot equal or exceed the subtotal.';
        return;
    }
    discountError.value   = '';
    applyingDiscount.value = true;
    router.patch(
        invoicesRoute.update.url({ invoice: props.invoice.id }),
        { discount: val },
        {
            onFinish: () => {
                applyingDiscount.value = false;
                discountOpen.value     = false;
            },
        },
    );
}

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: 'Invoices', href: '//staff.tutorsark.test/invoices' },
    { title: props.invoice.invoice_number, href: '#' },
]);
</script>

<template>
    <StaffLayout :title="`Invoice ${invoice.invoice_number}`" :breadcrumbs="breadcrumbs">
        <Head :title="`Invoice ${invoice.invoice_number}`" />

        <div class="space-y-6">

            <!-- ── Hero ───────────────────────────────────────────────────── -->
            <Card>
                <CardContent class="pt-6 pb-0">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge :variant="invoice.status_variant" class="uppercase tracking-wider text-xs px-2.5">
                                    {{ invoice.status_label }}
                                </Badge>
                                <Badge variant="secondary">{{ invoice.charge_type_label }}</Badge>
                                <Badge variant="outline">{{ invoice.subscription.plan }}</Badge>
                            </div>
                            <h1 class="font-mono text-3xl font-bold tracking-tight">{{ invoice.invoice_number }}</h1>
                            <p class="text-sm font-medium">{{ invoice.school.name }}</p>
                            <p class="text-xs text-muted-foreground font-mono select-all">{{ invoice.uuid }}</p>
                        </div>

                        <!-- Actions -->
                        <div class="flex flex-wrap gap-2">
                            <!-- Give Discount (pending only) -->
                            <Dialog v-if="isPending" v-model:open="discountOpen">
                                <DialogTrigger as-child>
                                    <Button variant="outline" size="sm">Give Discount</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>Apply Discount</DialogTitle>
                                        <DialogDescription>
                                            Apply a discount to <strong>{{ invoice.invoice_number }}</strong>.
                                            Current subtotal: <strong>{{ fmtAmount(invoice.subtotal, invoice.currency) }}</strong>.
                                        </DialogDescription>
                                    </DialogHeader>
                                    <div class="space-y-2 py-2">
                                        <Label for="discount-amount">Discount Amount <span class="text-destructive">*</span></Label>
                                        <Input
                                            id="discount-amount"
                                            v-model.number="discountAmount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            :placeholder="`Max ${fmtAmount(invoice.subtotal - 1, invoice.currency)}`"
                                            :class="discountError ? 'border-destructive' : ''"
                                            @input="discountError = ''"
                                        />
                                        <p v-if="discountError" class="text-sm text-destructive">{{ discountError }}</p>
                                        <p v-else-if="discountAmount" class="text-sm text-muted-foreground">
                                            New total: {{ fmtAmount(invoice.subtotal - Number(discountAmount), invoice.currency) }}
                                        </p>
                                    </div>
                                    <DialogFooter>
                                        <Button variant="outline" @click="discountOpen = false">Cancel</Button>
                                        <Button :disabled="applyingDiscount" @click="submitDiscount">
                                            {{ applyingDiscount ? 'Applying…' : 'Apply Discount' }}
                                        </Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>

                        </div>
                    </div>

                    <!-- Stat strip -->
                    <div class="mt-6 -mx-6 border-t grid grid-cols-2 sm:grid-cols-4 divide-x">
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Subtotal</p>
                            <p class="text-xl font-semibold mt-1 font-mono">{{ fmtAmount(invoice.subtotal, invoice.currency) }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Discount</p>
                            <p class="text-xl font-semibold mt-1 font-mono">
                                {{ invoice.discount > 0 ? fmtAmount(invoice.discount, invoice.currency) : '—' }}
                            </p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Total</p>
                            <p class="text-2xl font-bold mt-1 font-mono">{{ fmtAmount(invoice.total, invoice.currency) }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Due Date</p>
                            <p class="text-sm font-semibold mt-1">{{ fmtDate(invoice.due_date) }}</p>
                            <p v-if="invoice.paid_at" class="text-xs text-muted-foreground mt-0.5">
                                Paid {{ fmtDate(invoice.paid_at) }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- ── Details ─────────────────────────────────────────────────── -->
            <Card>
                <CardHeader><CardTitle class="text-base">Invoice Details</CardTitle></CardHeader>
                <CardContent>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div>
                            <dt class="text-muted-foreground">School</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.school.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Subscription</dt>
                            <dd class="mt-0.5">
                                <Link
                                    :href="subscriptionsRoute.show.url({ subscription: invoice.subscription.id })"
                                    class="font-mono text-xs hover:underline text-primary"
                                >
                                    {{ invoice.subscription.uuid }}
                                </Link>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Plan</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.subscription.plan }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Charge Type</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.charge_type_label }}</dd>
                        </div>
                        <div v-if="invoice.class_arms">
                            <dt class="text-muted-foreground">Class Arms</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.class_arms }}</dd>
                        </div>
                        <div v-if="invoice.academic_session_uuid">
                            <dt class="text-muted-foreground">Academic Session</dt>
                            <dd class="font-mono text-xs mt-0.5 truncate">{{ invoice.academic_session_uuid }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Created</dt>
                            <dd class="font-medium mt-0.5">{{ fmtDate(invoice.created_at) }}</dd>
                        </div>
                        <div v-if="invoice.paid_at">
                            <dt class="text-muted-foreground">Paid On</dt>
                            <dd class="font-medium mt-0.5">{{ fmtDate(invoice.paid_at) }}</dd>
                        </div>
                        <div v-if="invoice.payment_method">
                            <dt class="text-muted-foreground">Payment Method</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.payment_method }}</dd>
                        </div>
                        <div v-if="invoice.payment_reference">
                            <dt class="text-muted-foreground">Payment Reference</dt>
                            <dd class="font-mono text-xs mt-0.5">{{ invoice.payment_reference }}</dd>
                        </div>
                        <div v-if="invoice.recorded_by">
                            <dt class="text-muted-foreground">Recorded By</dt>
                            <dd class="font-medium mt-0.5">{{ invoice.recorded_by }}</dd>
                        </div>
                        <div v-if="invoice.notes" class="sm:col-span-2">
                            <dt class="text-muted-foreground">Notes</dt>
                            <dd class="mt-0.5 italic">{{ invoice.notes }}</dd>
                        </div>
                    </dl>
                </CardContent>
            </Card>

            <!-- ── Payments ────────────────────────────────────────────────── -->
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-base">
                        Payments
                        <Badge v-if="invoice.payments.length" variant="secondary" class="ml-2 tabular-nums">
                            {{ invoice.payments.length }}
                        </Badge>
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Reference</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Channel</TableHead>
                                <TableHead>Amount</TableHead>
                                <TableHead>Paid At</TableHead>
                                <TableHead class="w-10"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="p in invoice.payments" :key="p.id">
                                <TableCell class="font-mono text-xs">{{ p.reference ?? '—' }}</TableCell>
                                <TableCell>
                                    <Badge :variant="p.status_variant">{{ p.status_label }}</Badge>
                                </TableCell>
                                <TableCell class="capitalize text-sm text-muted-foreground">{{ p.channel ?? '—' }}</TableCell>
                                <TableCell class="font-mono text-sm font-medium">{{ fmtAmount(p.amount, p.currency) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ fmtDate(p.paid_at) }}</TableCell>
                                <TableCell>
                                    <Button variant="ghost" size="icon" class="h-8 w-8" as-child>
                                        <Link :href="paymentsRoute.show.url({ payment: p.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="invoice.payments.length === 0">
                                <TableCell colspan="6" class="py-8 text-center text-muted-foreground">
                                    No payments recorded for this invoice.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

        </div>
    </StaffLayout>
</template>
