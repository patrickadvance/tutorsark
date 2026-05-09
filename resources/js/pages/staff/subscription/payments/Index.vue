<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import * as paymentsRoute from '@/routes/staff/staff/payments';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { ExternalLink, Search, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

// ─── Types ───────────────────────────────────────────────────────────────────

interface PaginatedItem<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface Payment {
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
    invoice: { id: number; invoice_number: string };
    school: { id: number | null; name: string };
}

interface Option { value: string; label: string }

const props = defineProps<{
    payments: PaginatedItem<Payment>;
    statuses: Option[];
    channels: string[];
    filters: { search?: string; status?: string; channel?: string };
}>();

// ─── Helpers ─────────────────────────────────────────────────────────────────

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function fmtDateTime(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' });
}

function fmtAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

// ─── Filters ─────────────────────────────────────────────────────────────────

const ALL = '_all';

const filterValues = reactive({
    status:  props.filters.status  || ALL,
    channel: props.filters.channel || ALL,
    search:  props.filters.search  ?? '',
});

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
    router.get(paymentsRoute.index.url(), {
        search:  filterValues.search  || undefined,
        status:  filterValues.status  !== ALL ? filterValues.status  : undefined,
        channel: filterValues.channel !== ALL ? filterValues.channel : undefined,
    }, { preserveState: true, replace: true });
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: 'Payments', href: '#' },
];
</script>

<template>
    <StaffLayout title="Payments" :breadcrumbs="breadcrumbs">
        <Head title="Payments" />

        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Payments</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ payments.total }} total payment{{ payments.total !== 1 ? 's' : '' }}
                    </p>
                </div>
            </div>

            <!-- Filter bar -->
            <div class="flex flex-wrap items-end gap-3">
                <!-- Search -->
                <div class="min-w-48 flex-2 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Search</Label>
                    <div class="relative">
                        <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="localSearch"
                            placeholder="Reference, invoice #, school…"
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

                <!-- Channel -->
                <div v-if="channels.length" class="min-w-36 flex-1 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Channel</Label>
                    <Select v-model="filterValues.channel" @update:model-value="applyFilters">
                        <SelectTrigger><SelectValue placeholder="All channels" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL">All channels</SelectItem>
                            <SelectItem v-for="ch in channels" :key="ch" :value="ch">{{ ch }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Reference</TableHead>
                                <TableHead>School</TableHead>
                                <TableHead>Invoice</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Channel</TableHead>
                                <TableHead>Amount</TableHead>
                                <TableHead>Paid At</TableHead>
                                <TableHead class="w-10"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="p in payments.data" :key="p.id">
                                <TableCell class="font-mono text-xs">{{ p.reference ?? '—' }}</TableCell>
                                <TableCell class="font-medium">{{ p.school.name }}</TableCell>
                                <TableCell>
                                    <Link
                                        :href="invoicesRoute.show.url({ invoice: p.invoice.id })"
                                        class="font-mono text-xs hover:underline text-primary"
                                    >
                                        {{ p.invoice.invoice_number }}
                                    </Link>
                                </TableCell>
                                <TableCell>
                                    <Badge :variant="p.status_variant">{{ p.status_label }}</Badge>
                                </TableCell>
                                <TableCell class="capitalize text-sm text-muted-foreground">
                                    {{ p.channel ?? '—' }}
                                </TableCell>
                                <TableCell class="font-mono text-sm font-medium">
                                    {{ fmtAmount(p.amount, p.currency) }}
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">
                                    {{ fmtDate(p.paid_at) }}
                                </TableCell>
                                <TableCell>
                                    <Button variant="ghost" size="icon" class="h-8 w-8" as-child>
                                        <Link :href="paymentsRoute.show.url({ payment: p.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="payments.data.length === 0">
                                <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                    No payments found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="payments.last_page > 1" class="flex justify-center gap-1">
                <template v-for="link in payments.links" :key="link.label">
                    <Button v-if="link.url" :variant="link.active ? 'default' : 'outline'" size="sm" as-child>
                        <Link :href="link.url"><span v-html="link.label" /></Link>
                    </Button>
                    <Button v-else size="sm" variant="outline" disabled><span v-html="link.label" /></Button>
                </template>
            </div>
        </div>
    </StaffLayout>
</template>
