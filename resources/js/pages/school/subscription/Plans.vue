<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import PlanCards from '@/components/PlanCards.vue';
import { type BreadcrumbItem, type Plan } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { CheckCircle2, CreditCard, History, AlertTriangle } from 'lucide-vue-next';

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
    plan: { id: number; name: string; slug: string } | null;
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
    { title: 'Subscription', href: '/subscription' },
    { title: 'Plans', href: '/subscription/plans' },
];

const form = useForm({
    plan_id: props.plans[0]?.id ?? null,
    billing_cycle: 'monthly' as 'monthly' | 'termly' | 'annual',
});

const selectedPlan = computed(() => props.plans.find((plan) => plan.id === String(form.plan_id)) ?? null);
const selectedPrice = computed(() => selectedPlan.value?.prices.find((price) => price.billing_cycle === form.billing_cycle) ?? null);

const canSwitch = computed(() => !!props.currentSubscription && ['trial', 'active', 'past_due'].includes(props.currentSubscription.status));
const actionLabel = computed(() => (canSwitch.value ? 'Switch Plan' : 'Start Subscription'));
const actionEndpoint = computed(() => (canSwitch.value ? '/subscription/switch-plan' : '/subscription/subscribe'));

function money(amount: number | string, currency = 'NGN'): string {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(Number(amount));
}

function submit() {
    form.transform((data) => ({
        ...data,
        plan_id: Number(data.plan_id),
    })).post(actionEndpoint.value, { preserveScroll: true });
}

function handlePlanSubscribe(payload: { plan: Plan; cycle: 'monthly' | 'termly' | 'annual' }) {
    form.plan_id = payload.plan.id;
    form.billing_cycle = payload.cycle;
    submit();
}

function handleCycleChange(cycle: 'monthly' | 'termly' | 'annual') {
    form.billing_cycle = cycle;
}
</script>

<template>
    <Head title="Subscription Plans" />

    <SchoolLayout :breadcrumbs="breadcrumbs" title="Subscription Plans">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border bg-linear-to-br from-sky-50 via-background to-background p-6 shadow-sm dark:from-sky-950/20 lg:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-2">
                        <Badge variant="secondary" class="w-fit">Plan Catalog</Badge>
                        <h1 class="text-3xl font-bold tracking-tight">Choose the Right Plan</h1>
                        <p class="max-w-2xl text-sm text-muted-foreground sm:text-base">
                            Subscribe your school from the available plans below. If a valid subscription exists, selecting a plan will switch the current subscription.
                        </p>
                    </div>
                    <Link href="/subscription" class="w-full sm:w-auto">
                        <Button variant="outline" class="w-full sm:w-auto">
                            <History class="mr-2 h-4 w-4" />
                            Back to Subscriptions
                        </Button>
                    </Link>
                </div>
            </section>

            <Card v-if="currentSubscription">
                <CardHeader>
                    <CardTitle class="text-lg">Current Subscription</CardTitle>
                    <CardDescription>{{ school.name }}</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 md:grid-cols-4">
                    <div class="rounded-lg border p-3">
                        <div class="text-xs uppercase tracking-wide text-muted-foreground">Plan</div>
                        <div class="mt-1 font-semibold">{{ currentSubscription.plan?.name ?? 'N/A' }}</div>
                    </div>
                    <div class="rounded-lg border p-3">
                        <div class="text-xs uppercase tracking-wide text-muted-foreground">Status</div>
                        <div class="mt-1 font-semibold">{{ currentSubscription.status_label }}</div>
                    </div>
                    <div class="rounded-lg border p-3">
                        <div class="text-xs uppercase tracking-wide text-muted-foreground">Billing</div>
                        <div class="mt-1 font-semibold capitalize">{{ currentSubscription.billing_cycle }}</div>
                    </div>
                    <div class="rounded-lg border p-3">
                        <div class="text-xs uppercase tracking-wide text-muted-foreground">Amount</div>
                        <div class="mt-1 font-semibold">{{ money(currentSubscription.amount, currentSubscription.currency) }}</div>
                    </div>
                </CardContent>
            </Card>

            <PlanCards
                :plans="plans"
                :show-view-details="false"
                :show-public-cta="false"
                :show-subscribe-button="permissions.canManage"
                subscribe-button-label="Subscribe"
                @subscribe="handlePlanSubscribe"
                @cycle-change="handleCycleChange"
            />

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CheckCircle2 class="h-5 w-5 text-sky-600" />
                        {{ actionLabel }}
                    </CardTitle>
                    <CardDescription>
                        Confirm your selected plan and billing cycle.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label>Billing Cycle</Label>
                        <Select v-model="form.billing_cycle">
                            <SelectTrigger>
                                <SelectValue placeholder="Select cycle" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="cycle in billingCycles" :key="cycle.value" :value="cycle.value">
                                    {{ cycle.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.billing_cycle" class="text-xs text-destructive">{{ form.errors.billing_cycle }}</p>
                    </div>

                    <div v-if="selectedPlan && selectedPrice" class="rounded-lg border bg-muted/20 p-3 text-sm">
                        <div class="font-medium">{{ selectedPlan.name }}</div>
                        <div class="text-muted-foreground">{{ selectedPlan.description }}</div>
                        <div class="mt-2 font-semibold">
                            {{ money(selectedPrice.amount, selectedPlan.currency) }}
                            <span class="text-xs font-normal text-muted-foreground"> / {{ form.billing_cycle }}</span>
                        </div>
                    </div>

                    <p v-if="!canSwitch && currentSubscription" class="text-xs text-amber-700 dark:text-amber-300">
                        Current subscription status does not allow switching. A new subscription will be created when available.
                    </p>

                    <div v-if="permissions.canManage" class="space-y-2">
                        <Button :disabled="form.processing || !form.plan_id" @click="submit" class="w-full">
                            <CreditCard class="mr-2 h-4 w-4" />
                            {{ form.processing ? 'Processing...' : actionLabel }}
                        </Button>
                    </div>
                    <div v-else class="rounded-lg border border-destructive/20 bg-destructive/5 p-3 text-sm text-destructive">
                        <AlertTriangle class="mb-2 h-4 w-4" />
                        You don't have permission to manage subscriptions. Contact your administrator.
                    </div>
                </CardContent>
            </Card>
        </div>
    </SchoolLayout>
</template>
