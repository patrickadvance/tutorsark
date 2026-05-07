<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';
import { ArrowLeft } from 'lucide-vue-next';

interface Invoice {
    id: number;
    invoice_number: string;
    status: string;
    status_label: string;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
}

interface Subscription {
    id: number;
    uuid: string;
    school: { id: number; name: string };
    plan: { id: number; name: string; slug: string };
    status: string;
    status_label: string;
    status_color: string;
    billing_cycle: string;
    amount: number;
    currency: string;
    trial_ends_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    created_at: string;
    invoices: Invoice[];
}

interface Plan { id: number; name: string; slug: string }
interface StatusOption { value: string; label: string }

const props = defineProps<{
    subscription: Subscription;
    plans: Plan[];
    statuses: StatusOption[];
}>();

const form = useForm({
    plan_id:             String(props.subscription.plan.id),
    status:              props.subscription.status,
    billing_cycle:       props.subscription.billing_cycle,
    starts_at:           props.subscription.starts_at ? new Date(props.subscription.starts_at).toISOString().split('T')[0] : '',
    cancellation_reason: props.subscription.cancellation_reason ?? '',
});

function submit() {
    form.transform(data => ({
        ...data,
        plan_id: data.plan_id ? Number(data.plan_id) : null,
    })).patch(subscriptionsRoute.update.url({ subscription: props.subscription.id }));
}

function statusVariant(color: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        green: 'default', blue: 'secondary', red: 'destructive', orange: 'outline', gray: 'outline',
    };
    return map[color] ?? 'secondary';
}

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}
</script>

<template>
    <StaffLayout :title="`Subscription — ${subscription.school.name}`">
        <Head :title="`Subscription — ${subscription.school.name}`" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" as-child>
                    <Link :href="subscriptionsRoute.index.url()"><ArrowLeft class="h-4 w-4" /></Link>
                </Button>
                <div class="flex-1">
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight">{{ subscription.school.name }}</h1>
                        <Badge :variant="statusVariant(subscription.status_color)">
                            {{ subscription.status_label }}
                        </Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">{{ subscription.plan.name }} · {{ { monthly: 'Monthly', termly: 'Termly', annual: 'Annual' }[subscription.billing_cycle] ?? subscription.billing_cycle }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Summary cards -->
                <div class="space-y-4 lg:col-span-1">
                    <Card>
                        <CardHeader><CardTitle class="text-base">Details</CardTitle></CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Plan</span>
                                <span class="font-medium">{{ subscription.plan.name }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Amount</span>
                                <span class="font-mono font-medium">{{ formatAmount(subscription.amount, subscription.currency) }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Billing</span>
                                <span>{{ { monthly: 'Monthly', termly: 'Termly', annual: 'Annual' }[subscription.billing_cycle] ?? subscription.billing_cycle }}</span>
                            </div>
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Trial ends</span>
                                <span>{{ formatDate(subscription.trial_ends_at) }}</span>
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
                            <template v-if="subscription.cancelled_at">
                                <Separator />
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Cancelled</span>
                                    <span>{{ formatDate(subscription.cancelled_at) }}</span>
                                </div>
                            </template>
                        </CardContent>
                    </Card>
                </div>

                <!-- Edit form + invoices -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Edit form -->
                    <Card>
                        <CardHeader><CardTitle class="text-base">Update Subscription</CardTitle></CardHeader>
                        <CardContent>
                            <form @submit.prevent="submit" class="space-y-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        <Label>Plan</Label>
                                        <Select v-model="form.plan_id">
                                            <SelectTrigger><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="p in plans" :key="p.id" :value="String(p.id)">
                                                    {{ p.name }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div class="space-y-2">
                                        <Label>Status</Label>
                                        <Select v-model="form.status">
                                            <SelectTrigger><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                                                    {{ s.label }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        <Label>Billing Cycle</Label>
                                        <Select v-model="form.billing_cycle">
                                            <SelectTrigger><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="monthly">Monthly</SelectItem>
                                                <SelectItem value="termly">Termly</SelectItem>
                                                <SelectItem value="annual">Annual</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div></div>
                                </div>

                                <div class="space-y-2">
                                    <Label for="starts_at">Starts At</Label>
                                    <Input id="starts_at" v-model="form.starts_at" type="date" />
                                </div>

                                <div v-if="form.status === 'cancelled'" class="space-y-2">
                                    <Label for="cancellation_reason">Cancellation Reason</Label>
                                    <Textarea id="cancellation_reason" v-model="form.cancellation_reason" rows="2" />
                                </div>

                                <div class="flex justify-end">
                                    <Button type="submit" :disabled="form.processing">
                                        {{ form.processing ? 'Saving…' : 'Save Changes' }}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <!-- Recent invoices -->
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
                                        <TableHead>Status</TableHead>
                                        <TableHead>Total</TableHead>
                                        <TableHead>Due</TableHead>
                                        <TableHead>Paid</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="inv in subscription.invoices" :key="inv.id">
                                        <TableCell>
                                            <Link :href="invoicesRoute.show.url({ invoice: inv.id })" class="font-mono text-sm hover:underline">
                                                {{ inv.invoice_number }}
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            <Badge :variant="inv.status === 'paid' ? 'default' : inv.status === 'overdue' ? 'destructive' : 'secondary'">
                                                {{ inv.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell class="font-mono text-sm">{{ formatAmount(inv.total, inv.currency) }}</TableCell>
                                        <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.due_date) }}</TableCell>
                                        <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.paid_at) }}</TableCell>
                                    </TableRow>
                                    <TableRow v-if="subscription.invoices.length === 0">
                                        <TableCell colspan="5" class="py-8 text-center text-muted-foreground">No invoices yet.</TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>
