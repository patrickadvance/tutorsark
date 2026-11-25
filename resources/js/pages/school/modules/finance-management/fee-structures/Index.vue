<template>
    <SchoolLayout container title="Fee Structures" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Fee Structures</h2>
                <p class="text-muted-foreground">Define fee amounts per type, session, and class</p>
            </div>
        </div>

        <!-- Read-only warning -->
        <div class="flex gap-2.5 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-300">
            <TriangleAlert class="mt-0.5 size-4 shrink-0" />
            <p>Fee structures are <strong>read-only</strong> here. To add, edit, or remove fee structures, navigate to <strong>Session Management → Sessions → Fee Structures tab</strong>.</p>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by fee type..."
                class="w-full sm:max-w-xs"
                @input="search"
            />
            <Select v-model="filters.academic_session" @update:model-value="onSessionFilterChange">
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
                    <SelectItem v-for="t in filterTerms" :key="t.id" :value="String(t.id)">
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
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Fee Type</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead class="hidden lg:table-cell">Term</TableHead>
                            <TableHead class="hidden lg:table-cell">Class</TableHead>
                            <TableHead>Amount</TableHead>
                            <TableHead>Optional</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="feeStructures.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">                                No fee structures found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="fs in feeStructures.data" :key="fs.uuid">
                            <TableCell class="font-medium">{{ fs.fee_type?.name ?? '—' }}</TableCell>
                            <TableCell>{{ fs.academic_session?.name ?? '—' }}</TableCell>
                            <TableCell class="hidden lg:table-cell text-muted-foreground">
                                {{ fs.term?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-muted-foreground">
                                {{ fs.school_class?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="font-mono">{{ formatAmount(fs.amount) }}</TableCell>
                            <TableCell>
                                <Badge :variant="fs.is_optional ? 'secondary' : 'default'">
                                    {{ fs.is_optional ? 'Optional' : 'Required' }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="feeStructures.total > feeStructures.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ feeStructures.from }}–{{ feeStructures.to }} of {{ feeStructures.total }}</span>
            <div class="flex gap-2">
                <Link v-if="feeStructures.prev_page_url" :href="feeStructures.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="feeStructures.next_page_url" :href="feeStructures.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/finance-management/fee-structures';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { TriangleAlert } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface FeeType {
    id: number;
    name: string;
    code: string;
}

interface AcademicSession {
    id: number;
    name: string;
}

interface Term {
    id: number;
    name: string;
    academic_session_id: number;
}

interface SchoolClass {
    id: number;
    name: string;
}

interface FeeStructure {
    uuid: string;
    fee_type_id: number;
    academic_session_id: number;
    term_id: number;
    school_class_id: number;
    amount: string;
    description: string | null;
    is_optional: boolean;
    fee_type: FeeType | null;
    academic_session: AcademicSession | null;
    term: Term | null;
    school_class: SchoolClass | null;
}

interface PaginatedFeeStructures {
    data: FeeStructure[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    feeStructures: PaginatedFeeStructures;
    filters: { search?: string; academic_session?: string; term?: string; school_class?: string };
    feeTypes: FeeType[];
    academicSessions: AcademicSession[];
    terms: Term[];
    schoolClasses: SchoolClass[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: index.url() },
    { title: 'Fee Structures', href: '' },
];

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search:           props.filters?.search ?? '',
    academic_session: props.filters?.academic_session ?? 'all',
    term:             props.filters?.term ?? 'all',
    school_class:     props.filters?.school_class ?? 'all',
});

const filterTerms = computed(() =>
    filters.academic_session !== 'all'
        ? props.terms.filter(t => t.academic_session_id === Number(filters.academic_session))
        : props.terms,
);

const onSessionFilterChange = () => {
    filters.term = 'all';
    applyFilters();
};

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 400);
};

const applyFilters = () => {
    router.get(index.url(), { ...filters }, { preserveState: true, replace: true });
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(amount));


</script>
