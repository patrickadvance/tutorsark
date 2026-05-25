<template>
    <SchoolLayout container title="Transport Invoices" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Transport Invoices</h2>
                <p class="text-muted-foreground">All transport enrollment invoices and payment status</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:flex-wrap">
            <Input
                v-model="filters.search"
                placeholder="Search by person name or email..."
                class="w-full sm:max-w-sm"
                @input="applyFilters"
            />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44">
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
                            <TableHead>Person</TableHead>
                            <TableHead>Route</TableHead>
                            <TableHead>Term</TableHead>
                            <TableHead>Amount</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Due Date</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!invoices.data.length">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">
                                No invoices found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="inv in invoices.data" :key="inv.uuid">
                            <TableCell>
                                <div class="font-medium">{{ inv.enrollment?.user?.name ?? '—' }}</div>
                                <div class="text-xs text-muted-foreground">{{ inv.enrollment?.user?.email }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="font-medium text-sm">{{ inv.enrollment?.schedule?.transport_route?.name ?? '—' }}</div>
                                <div v-if="inv.enrollment?.schedule?.transport_route?.code" class="text-xs font-mono text-muted-foreground">
                                    {{ inv.enrollment.schedule.transport_route.code }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">{{ inv.enrollment?.schedule?.term?.name ?? '—' }}</div>
                            </TableCell>
                            <TableCell class="font-medium text-sm">
                                {{ formatAmount(inv.amount) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusVariant(inv.status)) as any" class="text-xs capitalize">
                                    {{ inv.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ inv.due_date ? fmtDate(inv.due_date) : '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="invoicesShow.url(inv)">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="invoices.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ invoices.from }} to {{ invoices.to }} of {{ invoices.total }} invoices
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!invoices.prev_page_url" @click="goToPage(invoices.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!invoices.next_page_url" @click="goToPage(invoices.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as invoicesIndex, show as invoicesShow } from '@/routes/school/transport-management/transport-invoices';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye, X } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface StatusOption { value: string; label: string; variant?: string }

interface InvoiceRow {
    uuid: string;
    amount: string | number;
    status: string;
    due_date?: string | null;
    enrollment?: {
        user?: { name: string; email: string } | null;
        schedule?: {
            transport_route?: { name: string; code?: string | null } | null;
            term?: { name: string } | null;
        } | null;
    } | null;
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    invoices: Paginated<InvoiceRow>;
    statuses: StatusOption[];
    filters: { search?: string; status?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport Invoices', href: invoicesIndex.url() },
];

// ─── Filters ─────────────────────────────────────────────────────────────────
const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
});

const hasActiveFilters = computed(() =>
    (filters.search?.trim() ?? '') !== '' ||
    (filters.status !== 'all' && filters.status !== '')
);

const applyFilters = () =>
    router.get(invoicesIndex.url(), {
        search: filters.search || undefined,
        status: filters.status !== 'all' ? filters.status : undefined,
    }, { preserveState: true, replace: true });

const clearFilters = () => {
    filters.search = '';
    filters.status = 'all';
    router.get(invoicesIndex.url(), {}, { preserveState: true, replace: true });
};

// ─── Pagination ───────────────────────────────────────────────────────────────
const goToPage = (page: number) =>
    router.get(invoicesIndex.url(), { ...filters, page }, { preserveState: true });

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getStatusVariant = (status: string) => {
    const map: Record<string, string> = { pending: 'secondary', partial: 'outline', paid: 'success', cancelled: 'destructive' };
    return map[status] ?? 'secondary';
};

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));

const fmtDate = (d: string) =>
    new Date(d).toLocaleDateString('en-NG', { day: '2-digit', month: 'short', year: 'numeric' });
</script>
