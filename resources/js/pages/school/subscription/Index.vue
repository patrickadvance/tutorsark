<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { AlertTriangle, CreditCard, FileText, RefreshCcw, XCircle } from 'lucide-vue-next';

interface Plan {
    id: number;
    name: string;
    slug: string;
}

interface SubscriptionRow {
    id: number;
    status: string;
    status_label: string;
    status_color: 'yellow' | 'green' | 'blue' | 'orange' | 'gray' | 'red';
    billing_cycle: 'monthly' | 'termly' | 'annual';
    amount: number;
    currency: string;
    trial_ends_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    plan: { id: number; name: string; slug: string } | null;
}

const props = defineProps<{
    school: { id: number; name: string };
    currentSubscription: SubscriptionRow | null;
    subscriptions: SubscriptionRow[];
    statusOptions: Array<{ value: string; label: string }>;
    permissions: { canView: boolean; canManage: boolean };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription', href: '/subscription' },
];

const cancelForm = useForm({
    reason: '',
});

const canRenew = computed(() => !!props.currentSubscription && props.currentSubscription.status === 'active');
const renewDialogOpen = ref(false);
const cancelDialogOpen = ref(false);
const selectedForRenew = ref<SubscriptionRow | null>(null);
const selectedForCancel = ref<SubscriptionRow | null>(null);

function statusVariant(color: SubscriptionRow['status_color']): 'default' | 'secondary' | 'destructive' | 'outline' {
    const variants: Record<SubscriptionRow['status_color'], 'default' | 'secondary' | 'destructive' | 'outline'> = {
        yellow: 'secondary',
        green: 'default',
        blue: 'secondary',
        orange: 'outline',
        gray: 'outline',
        red: 'destructive',
    };
    return variants[color] ?? 'secondary';
}

function money(amount: number, currency = 'NGN') {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

function date(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function openRenewDialog(subscription: SubscriptionRow) {
    selectedForRenew.value = subscription;
    renewDialogOpen.value = true;
}

function openCancelDialog(subscription: SubscriptionRow) {
    selectedForCancel.value = subscription;
    cancelDialogOpen.value = true;
}

function renew(subscription: SubscriptionRow) {
    useForm({}).post(`/subscription/${subscription.id}/renew`, {
        preserveScroll: true,
        onSuccess: () => {
            renewDialogOpen.value = false;
            selectedForRenew.value = null;
        },
    });
}

function cancel(subscription: SubscriptionRow) {
    cancelForm.post(`/subscription/${subscription.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelDialogOpen.value = false;
            selectedForCancel.value = null;
            cancelForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Subscription" />

    <SchoolLayout :breadcrumbs="breadcrumbs" title="Subscription">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border bg-linear-to-br from-emerald-50 via-background to-background shadow-sm dark:from-emerald-950/20">
                <div class="grid gap-6 p-6 lg:grid-cols-[1.3fr_0.7fr] lg:p-8">
                    <div class="space-y-3">
                        <Badge variant="success" class="w-fit">Subscription Module</Badge>
                        <h1 class="text-3xl font-bold tracking-tight">School Subscriptions</h1>
                        <p class="max-w-2xl text-sm text-muted-foreground sm:text-base">
                            Manage your subscription history from one smart dashboard. Renew active subscriptions, cancel specific entries, and navigate to plans or invoices with one click.
                        </p>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
                        <Link v-if="permissions.canManage" href="/subscription/plans" class="w-full">
                            <Button class="w-full justify-start">
                                <CreditCard class="mr-2 h-4 w-4" />
                                Go to Plans & Subscribe
                            </Button>
                        </Link>
                        <Link href="/subscription/invoices" class="w-full">
                            <Button variant="outline" class="w-full justify-start">
                                <FileText class="mr-2 h-4 w-4" />
                                View Subscription Invoices
                            </Button>
                        </Link>
                    </div>
                </div>
            </section>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CreditCard class="h-5 w-5 text-emerald-600" />
                        Current Active Subscription
                    </CardTitle>
                    <CardDescription>
                        {{ school.name }}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="currentSubscription" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Plan</div>
                            <div class="font-medium">{{ currentSubscription.plan?.name ?? '—' }}</div>
                        </div>
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Status</div>
                            <Badge :variant="statusVariant(currentSubscription.status_color)">
                                {{ currentSubscription.status_label }}
                            </Badge>
                        </div>
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Billing</div>
                            <div class="capitalize">{{ currentSubscription.billing_cycle }}</div>
                        </div>
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Amount</div>
                            <div>{{ money(currentSubscription.amount, currentSubscription.currency) }}</div>
                        </div>
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Starts</div>
                            <div>{{ date(currentSubscription.starts_at) }}</div>
                        </div>
                        <div class="space-y-2">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Ends</div>
                            <div>{{ date(currentSubscription.ends_at) }}</div>
                        </div>
                        <div class="space-y-2" v-if="currentSubscription.trial_ends_at">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Trial Ends</div>
                            <div>{{ date(currentSubscription.trial_ends_at) }}</div>
                        </div>
                        <div class="space-y-2" v-if="currentSubscription.cancellation_reason">
                            <div class="text-xs uppercase tracking-wide text-muted-foreground">Cancellation Reason</div>
                            <div>{{ currentSubscription.cancellation_reason }}</div>
                        </div>
                    </div>
                    <div v-else class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                        No active subscription found. Use the Plans page to subscribe your school to a new plan.
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Subscriptions History</CardTitle>
                    <CardDescription>
                        Renew action is available only for active subscriptions. Cancellation is handled per row.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto rounded-xl border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Plan</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Billing</th>
                                    <th class="px-4 py-3 font-semibold">Amount</th>
                                    <th class="px-4 py-3 font-semibold">Start</th>
                                    <th class="px-4 py-3 font-semibold">End</th>
                                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="subscription in subscriptions" :key="subscription.id" class="border-t">
                                    <td class="px-4 py-3 font-medium">{{ subscription.plan?.name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <Badge :variant="statusVariant(subscription.status_color)">
                                            {{ subscription.status_label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3 capitalize">{{ subscription.billing_cycle }}</td>
                                    <td class="px-4 py-3">{{ money(subscription.amount, subscription.currency) }}</td>
                                    <td class="px-4 py-3">{{ date(subscription.starts_at) }}</td>
                                    <td class="px-4 py-3">{{ date(subscription.ends_at) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div v-if="permissions.canManage" class="flex justify-end gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                :disabled="subscription.status !== 'active'"
                                                @click="openRenewDialog(subscription)"
                                            >
                                                Renew
                                            </Button>
                                            <Button
                                                variant="destructive"
                                                size="sm"
                                                :disabled="['cancelled', 'expired'].includes(subscription.status)"
                                                @click="openCancelDialog(subscription)"
                                            >
                                                Cancel
                                            </Button>
                                        </div>
                                        <div v-else class="text-sm text-muted-foreground">
                                            No manage permissions
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="subscriptions.length === 0">
                                    <td colspan="7" class="px-4 py-10 text-center text-muted-foreground">
                                        No subscriptions yet. Visit Plans to create a new subscription.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-start gap-2 rounded-md border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                        <AlertTriangle class="mt-0.5 h-4 w-4" />
                        <p>
                            Renewing an active subscription creates a new pending subscription of the same plan and billing cycle, with start date set from the previous end date.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog v-model:open="renewDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Renew Subscription</DialogTitle>
                    <DialogDescription>
                        A new pending subscription will be created from the end date of this active subscription.
                    </DialogDescription>
                </DialogHeader>

                <div class="rounded-lg border bg-muted/30 p-3 text-sm" v-if="selectedForRenew">
                    <p><span class="font-medium">Plan:</span> {{ selectedForRenew.plan?.name ?? '—' }}</p>
                    <p><span class="font-medium">Billing:</span> {{ selectedForRenew.billing_cycle }}</p>
                    <p><span class="font-medium">Current End Date:</span> {{ date(selectedForRenew.ends_at) }}</p>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="renewDialogOpen = false">Cancel</Button>
                    <Button :disabled="!selectedForRenew || !canRenew" @click="selectedForRenew && renew(selectedForRenew)">
                        Confirm Renewal
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="cancelDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Cancel Subscription</DialogTitle>
                    <DialogDescription>
                        This action will mark the selected subscription as cancelled.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-2">
                    <Label>Cancellation Reason (Optional)</Label>
                    <textarea
                        v-model="cancelForm.reason"
                        rows="3"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        placeholder="Enter cancellation reason..."
                    />
                    <p v-if="cancelForm.errors.reason" class="text-xs text-destructive">{{ cancelForm.errors.reason }}</p>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="cancelDialogOpen = false">Back</Button>
                    <Button
                        variant="destructive"
                        :disabled="!selectedForCancel || cancelForm.processing"
                        @click="selectedForCancel && cancel(selectedForCancel)"
                    >
                        Confirm Cancel
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </SchoolLayout>
</template>
