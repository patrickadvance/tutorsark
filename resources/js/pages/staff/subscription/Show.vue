<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import * as subscriptionsRoute from '@/routes/staff/subscriptions';
import * as invoicesRoute from '@/routes/staff/invoices';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';

interface Invoice {
    id: number;
    invoice_number: string;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    charge_type_label: string;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
    created_at: string;
}

interface StatusChangeRecord {
    from_status: string | null;
    to_status: string;
    changed_by: string | null;
    reason: string | null;
    changed_at: string;
}

interface Subscription {
    id: number;
    uuid: string;
    school: { id: number; name: string };
    plan: { id: number; name: string; slug: string };
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    billing_cycle: string;
    billing_cycle_label: string;
    auto_renew: boolean;
    amount: number;
    currency: string;
    trial_ends_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    grace_period_ends_at: string | null;
    created_at: string;
    created_by: string | null;
    invoices_count: number;
    paid_invoices_count: number;
    invoices: Invoice[];
    status_changes: StatusChangeRecord[];
}

const props = defineProps<{
    subscription: Subscription;
}>();

// ─── Cancel dialog ──────────────────────────────────────────────────────────

const cancelOpen        = ref(false);
const cancelReason      = ref('');
const cancelling        = ref(false);
const cancelReasonError = ref('');

function submitCancel() {
    if (!cancelReason.value.trim()) {
        cancelReasonError.value = 'A reason is required to cancel this subscription.';
        return;
    }
    cancelReasonError.value = '';
    cancelling.value = true;
    router.post(
        subscriptionsRoute.cancel.url({ subscription: props.subscription.id }),
        { reason: cancelReason.value.trim() },
        {
            onFinish: () => {
                cancelling.value = false;
                cancelOpen.value = false;
                cancelReason.value = '';
            },
        },
    );
}

const isCancelled = computed(() => props.subscription.status === 'cancelled');

const daysLabel = computed(() => {
    if (!props.subscription.ends_at) return null;
    const now  = Date.now();
    const ends = new Date(props.subscription.ends_at).getTime();
    const diff = Math.ceil((ends - now) / 86_400_000);
    if (diff > 0) return `${diff} days remaining`;
    return `Expired ${Math.abs(diff)} days ago`;
});

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatDateTime(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('en-NG', {
        dateStyle: 'medium', timeStyle: 'short',
    });
}

function formatAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: props.subscription.school.name, href: '#' },
]);
</script>

<template>
    <StaffLayout :title="`Subscription — ${subscription.school.name}`" :breadcrumbs="breadcrumbs">
        <Head :title="`Subscription — ${subscription.school.name}`" />

        <div class="space-y-6">
            <!-- ── Hero ──────────────────────────────────────────────────── -->
            <Card class="overflow-hidden">
                <CardContent class="pt-6 pb-0">
                    <!-- Name row + actions -->
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge :variant="subscription.status_variant" class="uppercase tracking-wider text-xs px-2.5">
                                    {{ subscription.status_label }}
                                </Badge>
                                <Badge variant="secondary">{{ subscription.plan.name }}</Badge>
                                <Badge variant="outline">{{ subscription.billing_cycle_label }}</Badge>
                            </div>
                            <h1 class="text-3xl font-bold tracking-tight">
                                {{ subscription.school.name }}
                            </h1>
                            <p class="text-xs text-muted-foreground font-mono select-all">
                                {{ subscription.uuid }}
                            </p>
                        </div>

                        <!-- Cancel dialog -->
                        <Dialog v-model:open="cancelOpen">
                            <DialogTrigger as-child>
                                <Button v-if="!isCancelled" variant="destructive" size="sm">
                                    Cancel Subscription
                                </Button>
                            </DialogTrigger>
                            <DialogScrollContent>
                                <DialogHeader>
                                    <DialogTitle>Cancel Subscription</DialogTitle>
                                    <DialogDescription>
                                        This will immediately cancel
                                        <strong>{{ subscription.school.name }}'s</strong>
                                        subscription. A reason is required.
                                    </DialogDescription>
                                </DialogHeader>
                                <div class="space-y-2 py-2">
                                    <Label for="cancel-reason">
                                        Reason <span class="text-destructive">*</span>
                                    </Label>
                                    <Textarea
                                        id="cancel-reason"
                                        v-model="cancelReason"
                                        placeholder="e.g. School requested cancellation"
                                        :rows="3"
                                        :class="cancelReasonError ? 'border-destructive focus-visible:ring-destructive' : ''"
                                        @input="cancelReasonError = ''"
                                    />
                                    <p v-if="cancelReasonError" class="text-sm text-destructive">
                                        {{ cancelReasonError }}
                                    </p>
                                </div>
                                <DialogFooter>
                                    <Button variant="outline" @click="cancelOpen = false">Keep Subscription</Button>
                                    <Button
                                        variant="destructive"
                                        :disabled="cancelling"
                                        @click="submitCancel"
                                    >
                                        {{ cancelling ? 'Cancelling…' : 'Yes, Cancel' }}
                                    </Button>
                                </DialogFooter>
                            </DialogScrollContent>
                        </Dialog>
                    </div>

                    <!-- Stat strip -->  
                    <div class="mt-6 -mx-6 border-t grid grid-cols-2 sm:grid-cols-4 divide-x">
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Amount</p>
                            <p class="text-xl font-semibold mt-1">{{ formatAmount(subscription.amount, subscription.currency) }}</p>
                            <p class="text-xs text-muted-foreground mt-0.5">{{ subscription.billing_cycle_label }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Period</p>
                            <p class="text-sm font-semibold mt-1">{{ formatDate(subscription.starts_at) }}</p>
                            <p class="text-xs text-muted-foreground mt-0.5">→ {{ formatDate(subscription.ends_at) }}</p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Timeline</p>
                            <p class="text-sm font-semibold mt-1">{{ daysLabel ?? '—' }}</p>
                            <p v-if="subscription.grace_period_ends_at" class="text-xs text-muted-foreground mt-0.5">
                                Grace → {{ formatDate(subscription.grace_period_ends_at) }}
                            </p>
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-xs text-muted-foreground uppercase tracking-wider">Invoices Paid</p>
                            <p class="text-xl font-semibold mt-1">
                                {{ subscription.paid_invoices_count }}<span class="text-muted-foreground font-normal text-base"> / {{ subscription.invoices_count }}</span>
                            </p>
                            <p class="text-xs text-muted-foreground mt-0.5">invoices</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- ── Details card (sidebar) ──────────────────────────── -->
                <div class="lg:col-span-1">
                    <Card>
                        <CardHeader><CardTitle class="text-base">Details</CardTitle></CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Plan</span>
                                <span class="font-medium">{{ subscription.plan.name }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Billing Cycle</span>
                                <span class="font-medium">{{ subscription.billing_cycle_label }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Amount</span>
                                <span class="font-mono font-medium">{{ formatAmount(subscription.amount, subscription.currency) }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Auto-Renew</span>
                                <span class="font-medium">{{ subscription.auto_renew ? 'Yes' : 'No' }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Starts</span>
                                <span>{{ formatDate(subscription.starts_at) }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Expires</span>
                                <span>{{ formatDate(subscription.ends_at) }}</span>
                            </div>
                            <template v-if="subscription.trial_ends_at">
                                <Separator />
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Trial Ends</span>
                                    <span>{{ formatDate(subscription.trial_ends_at) }}</span>
                                </div>
                            </template>
                            <template v-if="subscription.grace_period_ends_at">
                                <Separator />
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Grace Period</span>
                                    <span>{{ formatDate(subscription.grace_period_ends_at) }}</span>
                                </div>
                            </template>
                            <template v-if="subscription.status === 'cancelled'">
                                <Separator />
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Cancelled</span>
                                    <span>{{ formatDate(subscription.status_changes.findLast(sc => sc.to_status === 'cancelled')?.changed_at ?? null) }}</span>
                                </div>
                                <template v-if="subscription.status_changes.findLast(sc => sc.to_status === 'cancelled')?.reason">
                                    <Separator />
                                    <div>
                                        <p class="text-muted-foreground mb-1">Cancellation Reason</p>
                                        <p class="italic">{{ subscription.status_changes.findLast(sc => sc.to_status === 'cancelled')?.reason }}</p>
                                    </div>
                                </template>
                            </template>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Created</span>
                                <span>{{ formatDate(subscription.created_at) }}</span>
                            </div>
                            <template v-if="subscription.created_by">
                                <Separator />
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Created By</span>
                                    <span class="font-medium">{{ subscription.created_by }}</span>
                                </div>
                            </template>
                        </CardContent>
                    </Card>
                </div>

                <!-- ── Main column: invoices + status history ─────────── -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Recent Invoices -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle class="text-base">Recent Invoices</CardTitle>
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="invoicesRoute.index.url()">View all</Link>
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Invoice #</TableHead>
                                        <TableHead>Type</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Total</TableHead>
                                        <TableHead>Due / Paid</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="inv in subscription.invoices" :key="inv.id">
                                        <TableCell>
                                            <Link
                                                :href="invoicesRoute.show.url({ invoice: inv.id })"
                                                class="font-mono text-sm hover:underline"
                                            >
                                                {{ inv.invoice_number }}
                                            </Link>
                                        </TableCell>
                                        <TableCell class="text-sm text-muted-foreground">
                                            {{ inv.charge_type_label }}
                                        </TableCell>
                                        <TableCell>
                                            <Badge :variant="inv.status_variant" class="text-xs">
                                                {{ inv.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell class="font-mono text-sm">
                                            {{ formatAmount(inv.total, inv.currency) }}
                                        </TableCell>
                                        <TableCell class="text-sm text-muted-foreground">
                                            {{ inv.paid_at ? formatDate(inv.paid_at) : formatDate(inv.due_date) }}
                                        </TableCell>
                                    </TableRow>
                                    <TableRow v-if="subscription.invoices.length === 0">
                                        <TableCell colspan="5" class="py-8 text-center text-muted-foreground">
                                            No invoices yet.
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <!-- Status History timeline -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Status History</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div
                                v-if="subscription.status_changes.length === 0"
                                class="py-6 text-center text-sm text-muted-foreground"
                            >
                                No status changes recorded.
                            </div>
                            <ol v-else class="relative border-l border-muted space-y-6 ml-3">
                                <li
                                    v-for="(sc, idx) in subscription.status_changes"
                                    :key="idx"
                                    class="ml-6"
                                >
                                    <span
                                        class="absolute -left-2 flex h-4 w-4 items-center justify-center rounded-full bg-background border-2 border-primary"
                                    />
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Badge v-if="sc.from_status" variant="outline" class="text-xs capitalize">
                                            {{ sc.from_status.replace('_', ' ') }}
                                        </Badge>
                                        <span v-if="sc.from_status" class="text-muted-foreground text-xs">→</span>
                                        <Badge variant="default" class="text-xs capitalize">
                                            {{ sc.to_status.replace('_', ' ') }}
                                        </Badge>
                                        <span class="text-xs text-muted-foreground ml-1">
                                            {{ formatDateTime(sc.changed_at) }}
                                            <template v-if="sc.changed_by"> · {{ sc.changed_by }}</template>
                                            <template v-else> · System</template>
                                        </span>
                                    </div>
                                    <p v-if="sc.reason" class="mt-1 text-sm text-muted-foreground italic">
                                        "{{ sc.reason }}"
                                    </p>
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>
