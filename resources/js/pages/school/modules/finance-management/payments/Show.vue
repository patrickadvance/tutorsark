<template>
    <SchoolLayout container :title="`Payment – ${payment.student?.name ?? 'Payment'}`" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">

            <!-- Hero Card -->
            <Card class="relative overflow-hidden">
                <!-- Decorative background circles -->
                <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-primary/5" />
                <div class="pointer-events-none absolute -right-4 -top-4 h-28 w-28 rounded-full bg-primary/5 ring-1 ring-inset ring-primary/10" />
                <CardContent class="relative px-6 py-5">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary ring-2 ring-primary/20">
                            <Banknote class="h-5 w-5" />
                        </div>
                        <div class="min-w-0 space-y-1">
                            <p class="font-mono text-2xl font-bold tracking-tight">{{ formatAmount(payment.amount) }}</p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Badge :variant="payment.badge_variant" class="text-xs capitalize">{{ payment.status_label }}</Badge>
                                <span class="text-xs text-muted-foreground">{{ payment.paid_at }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0 text-xs text-muted-foreground">
                                <span v-if="payment.student" class="font-medium text-foreground">{{ payment.student.name }}</span>
                                <template v-if="payment.student">
                                    <span aria-hidden="true">·</span>
                                </template>
                                <span class="capitalize">{{ payment.channel_label }}</span>
                                <template v-if="payment.reference_number">
                                    <span aria-hidden="true">·</span>
                                    <span class="font-mono">{{ payment.reference_number }}</span>
                                </template>
                            </div>
                        </div>
                    </div>
                </CardContent>
                <!-- Footer: actions -->
                <div class="relative flex flex-wrap justify-end gap-2 border-t bg-muted/30 px-6 py-3">
                    <Button v-if="payment.status === 'pending'" size="sm" @click="confirmDialog = true">
                        Confirm Payment
                    </Button>
                    <Button v-if="payment.status === 'pending'" size="sm" variant="destructive" @click="cancelDialog = true">
                        Cancel Payment
                    </Button>
                </div>
            </Card>

            <!-- Main grid -->
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Left: Payment Details -->
                <div class="lg:col-span-2">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Payment Details</CardTitle>
                        </CardHeader>
                        <CardContent class="p-0">
                            <dl class="divide-y text-sm">
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Payment For</dt>
                                    <dd class="flex flex-col gap-0.5">
                                        <Badge v-if="payment.payable_type_label" :variant="(payment.payable_type_badge as any)" class="w-fit text-xs">
                                            {{ payment.payable_type_desc }}
                                        </Badge>
                                        <span v-if="payment.payable_reference" class="font-mono text-xs text-muted-foreground">{{ payment.payable_reference }}</span>
                                        <span v-if="!payment.payable_type_label" class="text-sm">—</span>
                                    </dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Amount</dt>
                                    <dd class="font-mono font-bold">{{ formatAmount(payment.amount) }}</dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Channel</dt>
                                    <dd class="capitalize">{{ payment.channel_label }}</dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Payment Date</dt>
                                    <dd>{{ payment.paid_at }}</dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Recorded By</dt>
                                    <dd>{{ payment.recorded_by ?? '—' }}</dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Receipt No.</dt>
                                    <dd class="font-mono">{{ payment.receipt_number ?? '—' }}</dd>
                                </div>
                                <div class="flex items-center gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Reference No.</dt>
                                    <dd class="font-mono">{{ payment.reference_number ?? '—' }}</dd>
                                </div>
                                <div v-if="payment.bank_account" class="flex items-start gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Bank Account</dt>
                                    <dd>
                                        {{ payment.bank_account.bank_name }} –
                                        <span class="font-mono">{{ payment.bank_account.account_number }}</span>
                                        ({{ payment.bank_account.account_name }})
                                    </dd>
                                </div>
                                <div v-if="payment.notes" class="flex items-start gap-4 px-6 py-3">
                                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Notes</dt>
                                    <dd class="whitespace-pre-line">{{ payment.notes }}</dd>
                                </div>
                            </dl>
                        </CardContent>
                    </Card>
                </div>

                <!-- Right: Status + History -->
                <div>
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Status</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex items-center gap-2">
                                <Badge :variant="payment.badge_variant" class="capitalize">
                                    {{ payment.status_label }}
                                </Badge>
                                <span class="text-xs text-muted-foreground">{{ payment.status_at }}</span>
                            </div>
                            <p v-if="payment.status_changed_by" class="text-xs text-muted-foreground">
                                by {{ payment.status_changed_by }}
                            </p>
                            <div v-if="payment.status_history.length > 0" class="space-y-0 border-t pt-2">
                                <p class="mb-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">History</p>
                                <div v-for="(sc, i) in payment.status_history" :key="i" class="flex gap-3">
                                    <div class="flex flex-col items-center">
                                        <div class="mt-1 h-2 w-2 shrink-0 rounded-full" :class="historyDotClass(sc.to)" />
                                        <div v-if="i < payment.status_history.length - 1" class="mt-1 w-px flex-1 bg-border" />
                                    </div>
                                    <div class="min-w-0 flex-1 pb-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <Badge :variant="sc.badge_variant" class="text-xs capitalize">{{ sc.to }}</Badge>
                                            <span class="text-xs text-muted-foreground">{{ sc.changed_at }}</span>
                                        </div>
                                        <p v-if="sc.changed_by" class="mt-0.5 text-xs text-muted-foreground">by {{ sc.changed_by }}</p>
                                        <p v-if="sc.reason" class="mt-0.5 text-xs italic text-foreground">{{ sc.reason }}</p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </SchoolLayout>

    <!-- Confirm Payment Dialog -->
    <Dialog v-model:open="confirmDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Confirm Payment</DialogTitle>
                <DialogDescription>
                    Issue a receipt number to confirm
                    <strong>{{ formatAmount(payment.amount) }}</strong> from
                    {{ payment.student?.name ?? 'the student' }}.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitConfirm" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="receipt-number">Receipt Number <span class="text-destructive">*</span></Label>
                    <Input
                        id="receipt-number"
                        v-model="confirmForm.receipt_number"
                        placeholder="e.g. RCP-0042"
                        :class="{ 'border-destructive': confirmForm.errors.receipt_number }"
                    />
                    <p v-if="confirmForm.errors.receipt_number" class="text-xs text-destructive">
                        {{ confirmForm.errors.receipt_number }}
                    </p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="confirmDialog = false" :disabled="confirmForm.processing">Back</Button>
                    <Button type="submit" :disabled="confirmForm.processing || !confirmForm.receipt_number">
                        {{ confirmForm.processing ? 'Confirming…' : 'Confirm & Issue Receipt' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Cancel Payment Dialog -->
    <Dialog v-model:open="cancelDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Cancel Payment</DialogTitle>
                <DialogDescription>
                    Are you sure you want to cancel this payment of
                    <strong>{{ formatAmount(payment.amount) }}</strong>
                    from {{ payment.student?.name ?? 'the student' }}?
                    This action cannot be undone.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitCancel" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="cancel-reason">Reason <span class="text-muted-foreground text-xs">(optional)</span></Label>
                    <Textarea
                        id="cancel-reason"
                        v-model="cancelForm.reason"
                        placeholder="e.g. Duplicate entry, incorrect amount…"
                        :rows="3"
                        class="resize-none"
                    />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="cancelDialog = false" :disabled="cancelForm.processing">Back</Button>
                    <Button type="submit" variant="destructive" :disabled="cancelForm.processing">
                        {{ cancelForm.processing ? 'Cancelling…' : 'Yes, Cancel Payment' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { index as paymentsIndex, confirm as confirmRoute, cancel as cancelRoute } from '@/routes/school/finance-management/payments';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Banknote } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface StatusChange {
    from: string;
    to: string;
    badge_variant: 'default' | 'secondary' | 'destructive' | 'outline';
    changed_by: string | null;
    reason: string | null;
    changed_at: string;
}

interface Payment {
    uuid: string;
    amount: string;
    channel: string;
    channel_label: string;
    paid_at: string;
    receipt_number: string | null;
    reference_number: string | null;
    notes: string | null;
    status: string;
    status_label: string;
    badge_variant: 'default' | 'secondary' | 'destructive' | 'outline';
    status_at: string | null;
    status_changed_by: string | null;
    payable_type: string | null;
    payable_type_label: string | null;
    payable_type_desc: string | null;
    payable_type_badge: string | null;
    payable_reference: string | null;
    student: { id: number; name: string } | null;
    bank_account: { bank_name: string; account_number: string; account_name: string } | null;
    recorded_by: string | null;
    created_at: string;
    status_history: StatusChange[];
}

interface Props {
    payment: Payment;
}

const props = defineProps<Props>();

// ── Confirm dialog ────────────────────────────────────────────────────────────

const confirmDialog = ref(false);
const confirmForm = useForm({ receipt_number: '' });

const submitConfirm = () => {
    confirmForm.patch(confirmRoute.url({ payment: props.payment.uuid }), {
        onSuccess: () => {
            confirmDialog.value = false;
            confirmForm.reset();
        },
    });
};

// ── Cancel dialog ─────────────────────────────────────────────────────────────

const cancelDialog = ref(false);
const cancelForm = useForm({ reason: '' });

const submitCancel = () => {
    cancelForm.patch(cancelRoute.url({ payment: props.payment.uuid }), {
        onSuccess: () => {
            cancelDialog.value = false;
            cancelForm.reset();
        },
    });
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (v: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const historyDotClass = (status: string): string => {
    switch (status) {
        case 'confirmed':  return 'bg-primary';
        case 'pending':    return 'bg-muted-foreground';
        case 'failed':
        case 'cancelled':
        case 'expired':    return 'bg-destructive';
        default:           return 'bg-muted-foreground';
    }
};

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: '/finance-management/fee-types' },
    { title: 'Payments', href: paymentsIndex.url() },
    { title: props.payment.student?.name ?? 'Payment', href: '#' },
]);
</script>
