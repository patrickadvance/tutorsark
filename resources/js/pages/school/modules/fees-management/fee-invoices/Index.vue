<template>
    <SchoolLayout container title="Fee Invoices" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Fee Invoices</h2>
            <p class="text-muted-foreground">Review and manage student term invoices</p>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by student name..."
                class="w-full sm:max-w-xs"
                @input="onSearch"
            />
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
            <Select v-model="filters.school_class" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Classes" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Classes</SelectItem>
                    <SelectItem v-for="c in schoolClasses" :key="c.id" :value="String(c.id)">
                        {{ c.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-36">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="hidden sm:table-cell">Invoice #</TableHead>
                            <TableHead>Student</TableHead>
                            <TableHead class="hidden md:table-cell">Session / Term</TableHead>
                            <TableHead class="hidden lg:table-cell">Class</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Total Paid</TableHead>
                            <TableHead class="hidden xl:table-cell">Due Date</TableHead>
                            <TableHead class="hidden xl:table-cell">Fee Lines</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="invoices.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">
                                No invoices found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="inv in invoices.data" :key="inv.uuid">
                            <TableCell class="hidden sm:table-cell font-mono text-xs text-muted-foreground whitespace-nowrap">
                                {{ inv.invoice_number ?? '—' }}
                            </TableCell>
                            <TableCell class="font-medium">
                                {{ inv.user?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="hidden md:table-cell text-sm text-muted-foreground">
                                {{ inv.academic_session?.name ?? '—' }}
                                <span class="opacity-50"> · </span>
                                {{ inv.term?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-sm text-muted-foreground">
                                {{ inv.academic_student?.academic_class?.school_class?.name ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(inv.status)" class="text-xs capitalize">
                                    {{ inv.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right font-mono text-sm text-green-600">
                                {{ formatAmount(inv.total_paid ?? 0) }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell text-sm text-muted-foreground">
                                {{ inv.due_date ?? '—' }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell text-sm tabular-nums text-muted-foreground">
                                {{ inv.student_fees_count }}
                            </TableCell>
                            <TableCell>
                                <Link :href="showRoute.url({ fee_invoice: inv.uuid })">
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
import { index as feeInvoicesIndex, show as showRoute } from '@/routes/school/fees-management/fee-invoices';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface Invoice {
    uuid: string;
    invoice_number: string | null;
    status: string;
    due_date: string | null;
    created_at: string;
    user: { id: number; name: string } | null;
    academic_session: { id: number; name: string } | null;
    term: { id: number; name: string } | null;
    academic_student: {
        academic_class: {
            school_class: { name: string } | null;
        } | null;
    } | null;
    student_fees_count: number;
    total_paid: number | null;
}

interface PaginatedInvoices {
    data: Invoice[];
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
        academic_session?: string;
        term?: string;
        status?: string;
        school_class?: string;
    };
    academicSessions: { id: number; name: string }[];
    terms: { id: number; name: string; academic_session_id: number }[];
    schoolClasses: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
}

const props = defineProps<Props>();

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search:           props.filters.search ?? '',
    academic_session: props.filters.academic_session ?? 'all',
    term:             props.filters.term ?? 'all',
    status:           props.filters.status ?? 'all',
    school_class:     props.filters.school_class ?? 'all',
});

const filteredTerms = computed(() =>
    filters.academic_session === 'all'
        ? props.terms
        : props.terms.filter(t => String(t.academic_session_id) === filters.academic_session)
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
    if (filters.search)                              params.search = filters.search;
    if (filters.academic_session !== 'all')          params.academic_session = filters.academic_session;
    if (filters.term !== 'all')                      params.term = filters.term;
    if (filters.status !== 'all')                    params.status = filters.status;
    if (filters.school_class !== 'all')              params.school_class = filters.school_class;

    router.get(feeInvoicesIndex.url(), params, { preserveState: true, replace: true });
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

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Fees Management', href: '/fees-management/fee-types' },
    { title: 'Fee Invoices', href: '#' },
];
</script>
