<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { Plus, ExternalLink } from 'lucide-vue-next';
import { ref } from 'vue';

interface PaginatedItem<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface Subscription {
    id: number;
    uuid: string;
    school: { id: number; name: string };
    plan: { id: number; name: string };
    status: string;
    status_label: string;
    status_color: string;
    billing_cycle: string;
    amount: number;
    currency: string;
    trial_ends_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
    created_at: string;
}

interface Plan { id: number; name: string; slug: string }
interface School { id: number; name: string }
interface StatusOption { value: string; label: string }

defineProps<{
    subscriptions: PaginatedItem<Subscription>;
    plans: Plan[];
    schools: School[];
    statuses: StatusOption[];
}>();

const showCreate = ref(false);

const form = useForm({
    school_id:    null as number | null,
    plan_id:      null as number | null,
    status:       'active',
    billing_cycle:'monthly',
    starts_at:    '',
});

function submit() {
    form.transform(data => ({
        ...data,
        school_id: data.school_id ? Number(data.school_id) : null,
        plan_id:   data.plan_id   ? Number(data.plan_id)   : null,
    })).post(subscriptionsRoute.store.url(), {
        onSuccess: () => { showCreate.value = false; form.reset(); },
    });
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
    <StaffLayout title="Subscriptions">
        <Head title="Subscriptions" />

        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Subscriptions</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ subscriptions.total }} total subscription{{ subscriptions.total !== 1 ? 's' : '' }}
                    </p>
                </div>
                <Button @click="showCreate = true">
                    <Plus class="mr-2 h-4 w-4" /> New Subscription
                </Button>
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>School</TableHead>
                                <TableHead>Plan</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Billing</TableHead>
                                <TableHead>Amount</TableHead>
                                <TableHead>Started</TableHead>
                                <TableHead>Expires</TableHead>
                                <TableHead class="w-10"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="sub in subscriptions.data" :key="sub.id">
                                <TableCell class="font-medium">{{ sub.school.name }}</TableCell>
                                <TableCell>{{ sub.plan.name }}</TableCell>
                                <TableCell>
                                    <Badge :variant="statusVariant(sub.status_color)">
                                        {{ sub.status_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="capitalize text-sm text-muted-foreground">{{ sub.billing_cycle }}</TableCell>
                                <TableCell class="font-mono text-sm">{{ formatAmount(sub.amount, sub.currency) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(sub.starts_at) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(sub.ends_at) }}</TableCell>
                                <TableCell>
                                    <Button variant="ghost" size="icon" class="h-8 w-8" as-child>
                                        <Link :href="subscriptionsRoute.show.url({ subscription: sub.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="subscriptions.data.length === 0">
                                <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                    No subscriptions found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="subscriptions.last_page > 1" class="flex justify-center gap-1">
                <template v-for="link in subscriptions.links" :key="link.label">
                    <Button
                        v-if="link.url"
                        :variant="link.active ? 'default' : 'outline'"
                        size="sm"
                        as-child
                    >
                        <Link :href="link.url">{{ link.label }}</Link>
                    </Button>
                    <Button v-else size="sm" variant="outline" disabled>{{ link.label }}</Button>
                </template>
            </div>
        </div>

        <!-- Create dialog -->
        <Dialog v-model:open="showCreate">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>New Subscription</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-2">
                        <Label>School <span class="text-destructive">*</span></Label>
                        <Select v-model="form.school_id">
                            <SelectTrigger><SelectValue placeholder="Select school…" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in schools" :key="s.id" :value="String(s.id)">
                                    {{ s.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.school_id" class="text-sm text-destructive">{{ form.errors.school_id }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label>Plan <span class="text-destructive">*</span></Label>
                        <Select v-model="form.plan_id">
                            <SelectTrigger><SelectValue placeholder="Select plan…" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="p in plans" :key="p.id" :value="String(p.id)">
                                    {{ p.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.plan_id" class="text-sm text-destructive">{{ form.errors.plan_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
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
                    </div>

                    <div class="space-y-2">
                        <Label for="starts_at">Starts At</Label>
                        <Input id="starts_at" v-model="form.starts_at" type="date" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showCreate = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Creating…' : 'Create' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </StaffLayout>
</template>
