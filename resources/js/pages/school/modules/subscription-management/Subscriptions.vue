<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SchoolSubscriptionCard, {
    type ActiveSubscription,
} from '@/components/subscription/SchoolSubscriptionCard.vue';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { CreditCard, Loader2 } from 'lucide-vue-next';

interface SubscriptionRow {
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
    auto_renew: boolean;
    plan: { id: number; name: string; slug: string } | null;
}

const { school, currentSubscription, pendingSubscription, subscriptions, permissions } = defineProps<{
    school: { id: number; name: string };
    currentSubscription: ActiveSubscription | null;
    pendingSubscription: ActiveSubscription | null;
    subscriptions: {
        data: SubscriptionRow[];
        current_page: number;
        last_page: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    statusOptions: Array<{ value: string; label: string }>;
    permissions: { canView: boolean; canManage: boolean };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription', href: '/subscription-management/subscriptions' },
];

// ── Renew ──────────────────────────────────────────────────────────────────
const renewForm = useForm({});
const renewDialogOpen = ref(false);
const selectedForRenew = ref<ActiveSubscription | null>(null);

function openRenewDialog(subscription: ActiveSubscription) {
    selectedForRenew.value = subscription;
    renewDialogOpen.value = true;
}

function confirmRenew() {
    if (!selectedForRenew.value) return;
    renewForm.post(`/subscription-management/subscriptions/${selectedForRenew.value.id}/renew`, {
        preserveScroll: true,
        onSuccess: () => {
            renewDialogOpen.value = false;
            selectedForRenew.value = null;
        },
    });
}

// ── Auto-renew ────────────────────────────────────────────────────────────
const autoRenewForm = useForm({});

function toggleAutoRenew(subscription: ActiveSubscription) {
    autoRenewForm.patch(`/subscription-management/subscriptions/${subscription.id}/auto-renew`, {
        preserveScroll: true,
    });
}

// ── Table helpers ──────────────────────────────────────────────────────────
function money(amount: number, currency = 'NGN') {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency, maximumFractionDigits: 0 }).format(amount);
}

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}
</script>

<template>
    <Head title="Subscription" />

    <SchoolLayout :breadcrumbs="breadcrumbs" title="Subscription">
        <div class="space-y-4">

            <!-- ── Active subscription card ───────────────────────────── -->
            <SchoolSubscriptionCard
                v-if="currentSubscription"
                :subscription="currentSubscription"
                :pending-upgrade="pendingSubscription"
                :school-name="school.name"
                :can-manage="permissions.canManage"
                @renew="openRenewDialog"
                @toggle-auto-renew="toggleAutoRenew"
            />

            <!-- ── Pending subscription (no active/trial/grace) ───── -->
            <SchoolSubscriptionCard
                v-else-if="pendingSubscription"
                :subscription="pendingSubscription"
                :school-name="school.name"
                :can-manage="permissions.canManage"
            />

            <!-- ── No subscription ─────────────────────────────────────── -->
            <div v-else class="flex flex-col items-center justify-center rounded-2xl border border-dashed bg-muted/30 py-16 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full border bg-background shadow-sm">
                    <CreditCard class="h-7 w-7 text-muted-foreground" />
                </div>
                <h3 class="text-lg font-semibold">No Active Subscription</h3>
                <p class="mx-auto mt-2 max-w-sm text-sm text-muted-foreground">
                    Choose a plan to unlock billing, renewals, and invoice tracking for your school.
                </p>
                <div class="mt-5">
                    <Button as-child>
                        <Link href="/subscription-management/plans">
                            <CreditCard class="mr-2 h-4 w-4" />
                            Browse Plans
                        </Link>
                    </Button>
                </div>
            </div>

            <!-- ── Subscription history ────────────────────────────────── -->
            <Card class="rounded-2xl">
                <CardHeader class="pb-3">
                    <CardTitle class="text-lg">Subscription History</CardTitle>
                    <CardDescription>All subscription records for {{ school.name }}.</CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto rounded-xl border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Plan</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Billing</th>
                                    <th class="px-4 py-3 font-semibold">Amount</th>
                                    <th class="px-4 py-3 font-semibold">Start</th>
                                    <th class="px-4 py-3 font-semibold">End</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr
                                    v-for="row in subscriptions.data"
                                    :key="row.id"
                                    class="transition-colors hover:bg-muted/30"
                                >
                                    <td class="px-4 py-3 font-medium">{{ row.plan?.name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <Badge :variant="row.status_variant" class="text-xs">
                                            {{ row.status_label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3 capitalize text-muted-foreground">{{ row.billing_cycle }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ money(row.amount, row.currency) }}</td>
                                    <td class="px-4 py-3 text-muted-foreground">{{ fmtDate(row.starts_at) }}</td>
                                    <td class="px-4 py-3 text-muted-foreground">{{ fmtDate(row.ends_at) }}</td>
                                </tr>
                                <tr v-if="subscriptions.data.length === 0">
                                    <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">
                                        No subscription records yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div v-if="subscriptions.last_page > 1" class="mt-4 flex justify-center gap-1">
                        <template v-for="link in subscriptions.links" :key="link.label">
                            <Button v-if="link.url" :variant="link.active ? 'default' : 'outline'" size="sm" as-child>
                                <Link :href="link.url"><span v-html="link.label" /></Link>
                            </Button>
                            <Button v-else size="sm" variant="outline" disabled><span v-html="link.label" /></Button>
                        </template>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ── Renew dialog ──────────────────────────────────────────────── -->
        <Dialog v-model:open="renewDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Confirm Renewal</DialogTitle>
                    <DialogDescription>
                        {{ selectedForRenew?.ends_at && new Date(selectedForRenew.ends_at) > new Date()
                            ? 'A new subscription will be scheduled to start when the current one ends.'
                            : 'A new subscription will be created and activated immediately.' }}
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedForRenew" class="rounded-xl border bg-muted/30 px-4 py-3 text-sm space-y-1">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Plan</span>
                        <span class="font-medium">{{ selectedForRenew.plan?.name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Billing cycle</span>
                        <span class="font-medium capitalize">{{ selectedForRenew.billing_cycle }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">
                            {{ selectedForRenew.ends_at && new Date(selectedForRenew.ends_at) > new Date() ? 'Renewal starts' : 'Starts' }}
                        </span>
                        <span class="font-medium">
                            {{ selectedForRenew.ends_at && new Date(selectedForRenew.ends_at) > new Date()
                                ? fmtDate(selectedForRenew.ends_at)
                                : 'Immediately' }}
                        </span>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" :disabled="renewForm.processing" @click="renewDialogOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="renewForm.processing" @click="confirmRenew">
                        <Loader2 v-if="renewForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ renewForm.processing ? 'Processing…' : 'Confirm Renewal' }}
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>
    </SchoolLayout>
</template>

