<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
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
import SchoolSelect from '@/components/SchoolSelect.vue';
import { ExternalLink, Search, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface PaginatedItem<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface Invoice {
    id: number;
    uuid: string;
    invoice_number: string;
    school: { id: number; name: string };
    subscription_id: number;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    charge_type: string;
    charge_type_label: string;
    academic_session_uuid: string | null;
    class_arms: number | null;
    subtotal: number;
    discount: number;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
    created_at: string;
}

interface StatusOption { value: string; label: string }
interface ChargeTypeOption { value: string; label: string }
interface School { id: number; name: string }

const props = defineProps<{
    invoices: PaginatedItem<Invoice>;
    statuses: StatusOption[];
    chargeTypes: ChargeTypeOption[];
    schools: School[];
    filters: { search?: string; status?: string; charge_type?: string; school_id?: string };
}>();

// ── Filters ───────────────────────────────────────────────────────────────────
const ALL = '_all';

const filterValues = reactive({
    status:      props.filters.status      || ALL,
    charge_type: props.filters.charge_type || ALL,
    school_id:   props.filters.school_id ? Number(props.filters.school_id) : null as number | null,
    search:      props.filters.search ?? '',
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

function onSchoolChange(id: number | null) {
    filterValues.school_id = id;
    applyFilters();
}

function applyFilters() {
    router.get(invoicesRoute.index.url(), {
        search:      filterValues.search      || undefined,
        status:      filterValues.status      !== ALL ? filterValues.status      : undefined,
        charge_type: filterValues.charge_type !== ALL ? filterValues.charge_type : undefined,
        school_id:   filterValues.school_id   ?? undefined,
    }, { preserveState: true, replace: true });
}

function chargeVariant(type: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        onboarding:    'default',
        session_setup: 'secondary',
        class_arm:     'outline',
    };
    return map[type] ?? 'secondary';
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
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: 'Invoices', href: '#' },
];
</script>

<template>
    <StaffLayout title="Invoices" :breadcrumbs="breadcrumbs">
        <Head title="Invoices" />

        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Invoices</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ invoices.total }} total invoice{{ invoices.total !== 1 ? 's' : '' }}
                    </p>
                </div>
                <p class="text-sm text-muted-foreground italic">Invoices are auto-generated by system events.</p>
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
                            placeholder="Invoice #, school name…"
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
                <div class="min-w-36 flex-1 space-y-1">
                    <Label class="text-xs font-medium text-muted-foreground">Charge Type</Label>
                    <Select v-model="filterValues.charge_type" @update:model-value="applyFilters">
                        <SelectTrigger><SelectValue placeholder="All types" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL">All types</SelectItem>
                            <SelectItem v-for="ct in chargeTypes" :key="ct.value" :value="ct.value">{{ ct.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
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
                                <TableHead>Invoice #</TableHead>
                                <TableHead>School</TableHead>
                                <TableHead>Type</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Class Arms</TableHead>
                                <TableHead>Subtotal</TableHead>
                                <TableHead>Total</TableHead>
                                <TableHead>Due</TableHead>
                                <TableHead>Paid</TableHead>
                                <TableHead class="w-10"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="inv in invoices.data" :key="inv.id">
                                <TableCell class="font-mono text-sm">{{ inv.invoice_number }}</TableCell>
                                <TableCell class="font-medium">{{ inv.school.name }}</TableCell>
                                <TableCell>
                                    <Badge :variant="chargeVariant(inv.charge_type)">
                                        {{ inv.charge_type_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <Badge :variant="inv.status_variant">
                                        {{ inv.status_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ inv.class_arms ?? '—' }}</TableCell>
                                <TableCell class="font-mono text-sm">{{ formatAmount(inv.subtotal, inv.currency) }}</TableCell>
                                <TableCell class="font-mono text-sm font-medium">{{ formatAmount(inv.total, inv.currency) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.due_date) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.paid_at) }}</TableCell>
                                <TableCell>
                                    <Button variant="ghost" size="icon" class="h-8 w-8" as-child>
                                        <Link :href="invoicesRoute.show.url({ invoice: inv.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="invoices.data.length === 0">
                                <TableCell colspan="10" class="py-12 text-center text-muted-foreground">
                                    No invoices yet. They will appear here automatically as schools subscribe, create sessions, and activate class arms.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="invoices.last_page > 1" class="flex justify-center gap-1">
                <template v-for="link in invoices.links" :key="link.label">
                    <Button v-if="link.url" :variant="link.active ? 'default' : 'outline'" size="sm" as-child>
                        <Link :href="link.url"><span v-html="link.label" /></Link>
                    </Button>
                    <Button v-else size="sm" variant="outline" disabled><span v-html="link.label" /></Button>
                </template>
            </div>
        </div>
    </StaffLayout>
</template>
