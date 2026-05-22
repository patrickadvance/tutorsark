<template>
    <SchoolLayout container title="Student Fees" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Student Fees</h2>
                <p class="text-muted-foreground">View and manage fee records for enrolled students</p>
            </div>
            <Link :href="invoicesIndex.url()">
                <Button variant="outline" size="sm">
                    <FileCheck2 class="mr-2 h-4 w-4" />
                    Fee Invoices
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by student name..."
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
            <Select v-model="filters.is_waived" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-36">
                    <SelectValue placeholder="All" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All</SelectItem>
                    <SelectItem value="0">Active</SelectItem>
                    <SelectItem value="1">Waived</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead>Fee</TableHead>
                            <TableHead class="hidden md:table-cell">Class / Term</TableHead>
                            <TableHead class="text-right">Amount</TableHead>
                            <TableHead class="hidden lg:table-cell text-right">Discount</TableHead>
                            <TableHead class="text-right">Net</TableHead>
                            <TableHead>Waived</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="studentFees.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">
                                No student fees found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="fee in studentFees.data" :key="fee.uuid">
                            <TableCell class="font-medium">
                                {{ fee.user?.name ?? '—' }}
                                <p class="text-xs text-muted-foreground">{{ fee.user?.email ?? '' }}</p>
                            </TableCell>
                            <TableCell>
                                {{ fee.fee_structure?.fee_type?.name ?? '—' }}
                                <Badge v-if="fee.fee_structure?.is_optional" variant="outline" class="ml-1 text-xs">
                                    Optional
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden md:table-cell text-sm text-muted-foreground">
                                {{ fee.fee_structure?.school_class?.name ?? '—' }}
                                <span class="opacity-50"> · </span>
                                {{ fee.fee_structure?.term?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="text-right font-mono">{{ formatAmount(fee.amount) }}</TableCell>
                            <TableCell class="hidden lg:table-cell text-right font-mono">
                                <span v-if="Number(fee.discount_amount) > 0" class="text-green-600">
                                    -{{ formatAmount(fee.discount_amount) }}
                                </span>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right font-mono font-medium">
                                {{ formatAmount(netAmount(fee)) }}
                            </TableCell>
                            <TableCell>
                                <Badge v-if="fee.is_waived" variant="outline">Waived</Badge>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button variant="ghost" size="icon" class="h-8 w-8">
                                            <MoreHorizontal class="h-4 w-4" />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem @click="openDiscount(fee)">
                                            <Tag class="mr-2 h-4 w-4" />
                                            Apply Discount
                                        </DropdownMenuItem>
                                        <DropdownMenuItem @click="openWaive(fee)">
                                            <Ban v-if="!fee.is_waived" class="mr-2 h-4 w-4" />
                                            <Undo2 v-else class="mr-2 h-4 w-4" />
                                            {{ fee.is_waived ? 'Remove Waiver' : 'Mark as Waived' }}
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="studentFees.total > studentFees.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ studentFees.from }}–{{ studentFees.to }} of {{ studentFees.total }}</span>
            <div class="flex gap-2">
                <Link v-if="studentFees.prev_page_url" :href="studentFees.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="studentFees.next_page_url" :href="studentFees.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
        <!-- ── Apply Discount Dialog ───────────────────────────────────────── -->
        <Dialog v-model:open="discountDialog.open">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Apply Discount</DialogTitle>
                    <DialogDescription v-if="discountDialog.fee">
                        {{ discountDialog.fee.user?.name }} —
                        {{ discountDialog.fee.fee_structure?.fee_type?.name }}
                        ({{ formatAmount(discountDialog.fee.amount) }})
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submitDiscount" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="discount-amount">Discount Amount <span class="text-destructive">*</span></Label>
                        <Input
                            id="discount-amount"
                            v-model="discountForm.discount_amount"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            :class="{ 'border-destructive': discountForm.errors.discount_amount }"
                        />
                        <p v-if="discountForm.errors.discount_amount" class="text-xs text-destructive">
                            {{ discountForm.errors.discount_amount }}
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="discount-reason">Reason</Label>
                        <Textarea
                            id="discount-reason"
                            v-model="discountForm.discount_reason"
                            placeholder="e.g. Scholarship, Staff child, Hardship waiver…"
                            :rows="2"
                            class="resize-none"
                        />
                        <p v-if="discountForm.errors.discount_reason" class="text-xs text-destructive">
                            {{ discountForm.errors.discount_reason }}
                        </p>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="discountDialog.open = false"
                            :disabled="discountForm.processing"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="discountForm.processing">
                            {{ discountForm.processing ? 'Saving…' : 'Apply Discount' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>

        <!-- ── Waive Fee Dialog ────────────────────────────────────────────────── -->
        <Dialog v-model:open="waiveDialog.open">
            <DialogScrollContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Mark as Waived</DialogTitle>
                    <DialogDescription v-if="waiveDialog.fee">
                        {{ waiveDialog.fee.user?.name }} —
                        {{ waiveDialog.fee.fee_structure?.fee_type?.name }}
                        ({{ formatAmount(waiveDialog.fee.amount) }})
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submitWaive" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="waive-reason">Reason <span class="text-muted-foreground text-xs">(optional)</span></Label>
                        <Textarea
                            id="waive-reason"
                            v-model="waiveForm.waive_reason"
                            placeholder="e.g. Scholarship, Hardship, Staff child…"
                            :rows="2"
                            class="resize-none"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="waiveDialog.open = false"
                            :disabled="waiveForm.processing"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="waiveForm.processing">
                            {{ waiveForm.processing ? 'Saving…' : 'Mark as Waived' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { discount, index, waive } from '@/routes/school/fees-management/student-fees';
import { index as invoicesIndex } from '@/routes/school/fees-management/fee-invoices';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Ban, FileCheck2, MoreHorizontal, Tag, Undo2 } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface User {
    id: number;
    name: string;
    email: string;
}

interface FeeType {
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

interface AcademicSession {
    id: number;
    name: string;
}

interface FeeStructure {
    id: number;
    amount: string;
    is_optional: boolean;
    fee_type: FeeType | null;
    term: Term | null;
    school_class: SchoolClass | null;
    academic_session: AcademicSession | null;
}

interface StudentFee {
    uuid: string;
    user: User | null;
    fee_structure: FeeStructure | null;
    amount: string;
    discount_amount: string;
    discount_reason: string | null;
    is_waived: boolean;
    waive_reason: string | null;
    waived_at: string | null;
    notes: string | null;
}

interface PaginatedStudentFees {
    data: StudentFee[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    studentFees: PaginatedStudentFees;
    filters: {
        search?: string;
        academic_session?: string;
        term?: string;
        school_class?: string;
        is_waived?: string;
    };
    academicSessions: AcademicSession[];
    terms: Term[];
    schoolClasses: SchoolClass[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Fees Management', href: index.url() },
    { title: 'Student Fees', href: '' },
];

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search:           props.filters?.search ?? '',
    academic_session: props.filters?.academic_session ?? 'all',
    term:             props.filters?.term ?? 'all',
    school_class:     props.filters?.school_class ?? 'all',
    is_waived:        props.filters?.is_waived ?? 'all',
});

const filterTerms = computed(() =>
    filters.academic_session !== 'all'
        ? props.terms.filter((t) => t.academic_session_id === Number(filters.academic_session))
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

const netAmount = (fee: StudentFee) => (Number(fee.amount) - Number(fee.discount_amount)).toFixed(2);

// ── Apply Discount ────────────────────────────────────────────────────────────

const discountDialog = reactive<{ open: boolean; fee: StudentFee | null }>({ open: false, fee: null });
const discountForm = useForm({ discount_amount: '' as string | number, discount_reason: '' });

const openDiscount = (fee: StudentFee) => {
    discountDialog.fee = fee;
    discountForm.discount_amount = Number(fee.discount_amount) > 0 ? Number(fee.discount_amount) : '';
    discountForm.discount_reason = fee.discount_reason ?? '';
    discountDialog.open = true;
};

const submitDiscount = () => {
    if (!discountDialog.fee) return;
    discountForm.patch(discount.url({ studentFee: discountDialog.fee.uuid }), {
        preserveScroll: true,
        onSuccess: () => { discountDialog.open = false; },
    });
};

// ── Toggle Waive ──────────────────────────────────────────────────────────────

const waiveDialog = reactive<{ open: boolean; fee: StudentFee | null }>({ open: false, fee: null });
const waiveForm = useForm({ waive_reason: '' });

const openWaive = (fee: StudentFee) => {
    if (fee.is_waived) {
        // Removing a waiver doesn't need a reason — send immediately
        router.patch(waive.url({ studentFee: fee.uuid }), {}, { preserveScroll: true });
        return;
    }
    waiveDialog.fee = fee;
    waiveForm.reset();
    waiveDialog.open = true;
};

const submitWaive = () => {
    if (!waiveDialog.fee) return;
    waiveForm.patch(waive.url({ studentFee: waiveDialog.fee.uuid }), {
        preserveScroll: true,
        onSuccess: () => { waiveDialog.open = false; },
    });
};
</script>
