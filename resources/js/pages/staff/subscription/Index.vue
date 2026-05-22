<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import * as subscriptionsRoute from '@/routes/staff/subscriptions';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    Dialog, DialogScrollContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import SchoolSelect from '@/components/SchoolSelect.vue';
import { Plus, ExternalLink, Search, X } from 'lucide-vue-next';
import { ref, reactive } from 'vue';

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
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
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

const props = defineProps<{
    subscriptions: PaginatedItem<Subscription>;
    plans: Plan[];
    schools: School[];
    statuses: StatusOption[];
    filters: { search?: string; status?: string; plan_id?: string; school_id?: string };
}>();

const showCreate = ref(false);

// ── Filters ──────────────────────────────────────────────────────────────────
const ALL = '_all';

const filterValues = reactive({
    search:    props.filters.search    ?? '',
    status:    props.filters.status    || ALL,
    plan_id:   props.filters.plan_id   || ALL,
    school_id: props.filters.school_id ? Number(props.filters.school_id) : null,
});

function onSchoolChange(id: number | null) {
    filterValues.school_id = id;
    applyFilters();
}

// Local value drives the input — filterValues.search only updated when we actually search
const localSearch = ref(filterValues.search);

let searchTimer: ReturnType<typeof setTimeout>;
function onSearchInput(val: string) {
    localSearch.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        filterValues.search = localSearch.value;
        applyFilters();
    }, 600);
}
function onSearchBlur() {
    clearTimeout(searchTimer);
    filterValues.search = localSearch.value;
    applyFilters();
}
function onSearchEnter() {
    clearTimeout(searchTimer);
    filterValues.search = localSearch.value;
    applyFilters();
}
function clearSearch() {
    clearTimeout(searchTimer);
    localSearch.value = '';
    filterValues.search = '';
    applyFilters();
}

function applyFilters() {
    router.get(subscriptionsRoute.index.url(), {
        search:    filterValues.search    || undefined,
        status:    filterValues.status    !== ALL ? filterValues.status    : undefined,
        plan_id:   filterValues.plan_id   !== ALL ? filterValues.plan_id   : undefined,
        school_id: filterValues.school_id ?? undefined,
    }, { preserveState: true, replace: true });
}

// ── Create form ───────────────────────────────────────────────────────────────
const form = useForm({
    school_id:    null as number | null,
    plan_id:      null as number | null,
    billing_cycle:'monthly',
    starts_at:    '',
});

function submit() {
    form.transform(data => ({
        ...data,
        plan_id: data.plan_id ? Number(data.plan_id) : null,
    })).post(subscriptionsRoute.store.url(), {
        onSuccess: () => { showCreate.value = false; form.reset(); },
    });
}

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '#' },
];
</script>

<template>
    <StaffLayout title="Subscriptions" :breadcrumbs="breadcrumbs">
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

            <!-- Filter bar -->
            <div class="flex flex-wrap items-end gap-3">
                <!-- Text search -->
                <div class="min-w-48 flex-2 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Search</Label>
                    <div class="relative">
                        <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="localSearch"
                            placeholder="School name, plan…"
                            class="pl-8"
                            :class="localSearch ? 'pr-8' : ''"
                            @input="onSearchInput(($event.target as HTMLInputElement).value)"
                            @blur="onSearchBlur"
                            @keydown.enter="onSearchEnter"
                        />
                        <button
                            v-if="localSearch"
                            type="button"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                            @click="clearSearch"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- Status -->
                <div class="min-w-36 flex-1 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Status</Label>
                    <Select v-model="filterValues.status" @update:model-value="applyFilters">
                        <SelectTrigger><SelectValue placeholder="All statuses" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL">All statuses</SelectItem>
                            <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Plan -->
                <div class="min-w-36 flex-1 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Plan</Label>
                    <Select v-model="filterValues.plan_id" @update:model-value="applyFilters">
                        <SelectTrigger><SelectValue placeholder="All plans" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL">All plans</SelectItem>
                            <SelectItem v-for="p in plans" :key="p.id" :value="String(p.id)">{{ p.name }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- School — searchable combobox -->
                <div class="min-w-48 flex-2 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">School</Label>
                    <SchoolSelect
                        :schools="schools"
                        :model-value="filterValues.school_id"
                        allow-all
                        @update:model-value="onSchoolChange"
                    />
                </div>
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
                                    <Badge :variant="sub.status_variant">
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
            <DialogScrollContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>New Subscription</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-2">
                        <Label>School <span class="text-destructive">*</span></Label>
                        <SchoolSelect
                            :schools="schools"
                            :model-value="form.school_id"
                            placeholder="Search schools…"
                            :error="form.errors.school_id"
                            required
                            @update:model-value="form.school_id = $event"
                        />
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
            </DialogScrollContent>
        </Dialog>
    </StaffLayout>
</template>
