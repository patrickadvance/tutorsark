<template>
    <SchoolLayout container title="Invoices" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Invoices</h2>
            <p class="text-muted-foreground">Review and manage all student invoices</p>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by student name..."
                class="w-full sm:max-w-xs"
                @input="onSearch"
            />
            <Select v-model="filters.type" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44">
                    <SelectValue placeholder="All Types" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in invoiceTypes" :key="t.value" :value="t.value">
                        {{ t.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.academic_session" @update:model-value="onSessionChange">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All Sessions" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem v-for="s in academicSessions" :key="s.id" :value="String(s.id)">
                        {{ s.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.term" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Terms" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Terms</SelectItem>
                    <SelectItem v-for="t in filteredTerms" :key="t.id" :value="String(t.id)">
                        {{ t.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button v-if="hasActiveFilters" variant="ghost" size="sm" @click="clearFilters">
                <X class="mr-1.5 h-3.5 w-3.5" />
                Clear
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead>Invoice #</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Session / Term</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                            <TableHead class="text-right">Balance</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden xl:table-cell">Due Date</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!invoices.data.length">
                            <TableCell colspan="9" class="py-10 text-center text-muted-foreground">
                                No invoices found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="inv in invoices.data" :key="inv.uuid">
                            <TableCell>
                                <div class="font-medium text-sm">{{ inv.user?.name ?? '—' }}</div>
                            </TableCell>
                            <TableCell>
                                <span v-if="inv.invoice_number" class="font-mono text-sm">{{ inv.invoice_number }}</span>
                                <span v-else class="text-muted-foreground text-sm">—</span>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="typeVariant(inv.type)" class="text-xs capitalize">
                                    {{ inv.type_label }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">{{ inv.academic_session?.name ?? '—' }}</div>
                                <div class="text-xs text-muted-foreground">{{ inv.term?.name ?? '—' }}</div>
                            </TableCell>
                            <TableCell class="text-right font-mono text-sm">
                                {{ formatAmount(inv.total) }}
                            </TableCell>
                            <TableCell class="text-right font-mono text-sm"
                                :class="Number(inv.balance) > 0 ? 'text-destructive' : 'text-green-600'">
                                {{ formatAmount(inv.balance) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(inv.status)" class="text-xs capitalize">
                                    {{ inv.status_label }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden xl:table-cell text-sm text-muted-foreground">
                                {{ inv.due_date ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Link :href="showRoute.url({ invoice: inv.uuid })">
                                    <Button variant="ghost" size="icon" class="h-8 w-8">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="invoices.total > invoices.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ invoices.from }}–{{ invoices.to }} of {{ invoices.total }}</span>
            <div class="flex gap-2">
                <Link v-if="invoices.prev_page_url" :href="invoices.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="invoices.next_page_url" :href="invoices.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as invoicesIndex, show as showRoute } from '@/routes/school/finance-management/invoices';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye, X } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface InvoiceRow {
    uuid: string;
    invoice_number: string | null;
    type: string;
    type_label: string;
    status: string;
    status_label: string;
    due_date: string | null;
    total: string;
    balance: string;
    created_at: string;
    user: { id: number; name: string } | null;
    academic_session: { id: number; name: string } | null;
    term: { id: number; name: string } | null;
}

interface PaginatedInvoices {
    data: InvoiceRow[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    invoices: PaginatedInvoices;
    filters: {
        search?: string;
        type?: string;
        academic_session?: string;
        term?: string;
        status?: string;
    };
    academicSessions: { id: number; name: string }[];
    terms: { id: number; name: string; academic_session_id: number }[];
    statuses: { value: string; label: string }[];
    invoiceTypes: { value: string; label: string }[];
}

const props = defineProps<Props>();

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search:           props.filters.search ?? '',
    type:             props.filters.type ?? 'all',
    academic_session: props.filters.academic_session ?? 'all',
    term:             props.filters.term ?? 'all',
    status:           props.filters.status ?? 'all',
});

const filteredTerms = computed(() =>
    filters.academic_session === 'all'
        ? props.terms
        : props.terms.filter(t => String(t.academic_session_id) === filters.academic_session)
);

const hasActiveFilters = computed(() =>
    filters.search !== '' || filters.type !== 'all' || filters.academic_session !== 'all' ||
    filters.term !== 'all' || filters.status !== 'all'
);

let searchTimer: ReturnType<typeof setTimeout> | null = null;

const onSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
};

const onSessionChange = () => {
    filters.term = 'all';
    applyFilters();
};

const applyFilters = () => {
    const params: Record<string, string> = {};
    if (filters.search)                     params.search = filters.search;
    if (filters.type !== 'all')             params.type = filters.type;
    if (filters.academic_session !== 'all') params.academic_session = filters.academic_session;
    if (filters.term !== 'all')             params.term = filters.term;
    if (filters.status !== 'all')           params.status = filters.status;

    router.get(invoicesIndex.url(), params, { preserveState: true, replace: true });
};

const clearFilters = () => {
    filters.search = '';
    filters.type = 'all';
    filters.academic_session = 'all';
    filters.term = 'all';
    filters.status = 'all';
    applyFilters();
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (v: number | string) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (status) {
        case 'paid':      return 'default';
        case 'partial':   return 'secondary';
        case 'pending':   return 'outline';
        case 'cancelled': return 'destructive';
        default:          return 'outline';
    }
};

const typeVariant = (type: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (type) {
        case 'school_fee': return 'default';
        case 'transport':  return 'secondary';
        default:           return 'outline';
    }
};

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: '#' },
    { title: 'Invoices', href: '#' },
];
</script>
