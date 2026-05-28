<template>
    <SchoolLayout container title="All Loans" class="space-y-4" :breadcrumbs="breadcrumbs">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">All Loans</h2>
                <p class="text-muted-foreground">Across all libraries</p>
            </div>
        </div>

        <!-- Stats strip -->
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Active</p>
                <p class="mt-2 text-2xl font-bold">{{ stats.total_active }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Overdue</p>
                <p class="mt-2 text-2xl font-bold" :class="stats.overdue > 0 ? 'text-red-600' : ''">{{ stats.overdue }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Fines Due</p>
                <p class="mt-2 text-2xl font-bold" :class="stats.fines_unpaid > 0 ? 'text-red-600' : ''">{{ formatCurrency(stats.fines_unpaid) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input v-model="filters.search" placeholder="Search book title or member name…" class="w-full sm:max-w-xs" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.library" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48"><SelectValue placeholder="Library" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Libraries</SelectItem>
                    <SelectItem v-for="lib in libraries" :key="lib.uuid" :value="lib.uuid">{{ lib.name }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Book</TableHead>
                            <TableHead>Member</TableHead>
                            <TableHead>Library</TableHead>
                            <TableHead>Issued</TableHead>
                            <TableHead>Due Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Fine</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="loans.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">No loans found.</TableCell>
                        </TableRow>
                        <TableRow v-for="loan in loans.data" :key="loan.uuid">
                            <TableCell>
                                <div class="font-medium">{{ loan.copy?.book?.title }}</div>
                                <div class="font-mono text-xs text-muted-foreground">{{ loan.copy?.barcode }}</div>
                            </TableCell>
                            <TableCell>{{ loan.member?.user?.name }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ loan.library?.name }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ formatDate(loan.issued_at) }}</TableCell>
                            <TableCell>
                                <span :class="isOverdue(loan) ? 'font-semibold text-red-600' : ''">{{ formatDate(loan.due_date) }}</span>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(statusVariant(loan.status) as any)">{{ statusLabel(loan.status) }}</Badge>
                            </TableCell>
                            <TableCell>
                                <span v-if="loan.fine_amount > 0" :class="loan.fine_waived ? 'line-through text-muted-foreground text-xs' : loan.fine_paid ? 'text-green-600 text-xs' : 'text-red-600 text-xs font-medium'">
                                    {{ formatCurrency(loan.fine_amount) }}
                                </span>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        v-if="isActive(loan.status)"
                                        variant="ghost" size="icon"
                                        title="Return"
                                        @click="openReturn(loan)"
                                    >
                                        <Undo2 class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        v-if="loan.fine_amount > 0 && !loan.fine_waived && !loan.fine_paid"
                                        variant="ghost" size="icon"
                                        class="text-muted-foreground"
                                        title="Waive Fine"
                                        @click="waiveFine(loan)"
                                    >
                                        <CircleSlash class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="loans.last_page > 1" class="flex justify-end gap-2">
            <Button variant="outline" size="sm" :disabled="!loans.prev_page_url" @click="goToPage(loans.current_page - 1)">Previous</Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">{{ loans.current_page }} / {{ loans.last_page }}</span>
            <Button variant="outline" size="sm" :disabled="!loans.next_page_url" @click="goToPage(loans.current_page + 1)">Next</Button>
        </div>
    </SchoolLayout>

    <!-- Return Dialog -->
    <Dialog :open="returnDialogOpen" @update:open="returnDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Return Book</DialogTitle>
                <DialogDescription>Process return for <strong>{{ returnTarget?.copy?.book?.title }}</strong>.</DialogDescription>
            </DialogHeader>

            <div class="space-y-1.5">
                <Label>Notes</Label>
                <Textarea v-model="returnForm.notes" placeholder="Condition notes on return…" />
                <InputError :message="returnForm.errors.notes" />
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="returnDialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="returnForm.processing" @click="submitReturn">
                    <Loader2 v-if="returnForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ returnForm.processing ? 'Processing…' : 'Confirm Return' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { CircleSlash, Loader2, Undo2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface LibraryOption { uuid: string; name: string; }
interface Loan {
    uuid: string;
    issued_at: string;
    due_date: string;
    status: string;
    fine_amount: number;
    fine_waived: boolean;
    fine_paid: boolean;
    returned_at: string | null;
    library: LibraryOption | null;
    copy: { barcode: string; book: { title: string } | null } | null;
    member: { user: { name: string } | null } | null;
}
interface EnumOption { value: string; label: string; variant: string; }

const props = defineProps<{
    loans: { data: Loan[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    stats: { total_active: number; overdue: number; fines_unpaid: number };
    libraries: LibraryOption[];
    statuses: EnumOption[];
    filters: { search?: string; status?: string; library?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: 'Loans', href: '#' },
];

const baseUrl = '/library-management/loans';
const filters = reactive({
    search:  props.filters.search ?? '',
    status:  props.filters.status ?? 'all',
    library: props.filters.library ?? 'all',
});

const returnDialogOpen = ref(false);
const returnTarget = ref<Loan | null>(null);
const returnForm = useForm({ notes: '' });

function loanBaseUrl(loan: Loan) {
    return `/library-management/libraries/${loan.library?.uuid}/loans`;
}

function openReturn(loan: Loan) { returnTarget.value = loan; returnForm.reset(); returnDialogOpen.value = true; }

function submitReturn() {
    if (!returnTarget.value) return;
    returnForm.patch(`${loanBaseUrl(returnTarget.value)}/${returnTarget.value.uuid}/return`, {
        onSuccess: () => { returnDialogOpen.value = false; },
    });
}

function waiveFine(loan: Loan) {
    router.patch(`${loanBaseUrl(loan)}/${loan.uuid}/waive-fine`);
}

function isActive(status: string) { return status === 'issued' || status === 'overdue'; }
function isOverdue(loan: Loan) { return loan.status === 'overdue' || (isActive(loan.status) && new Date(loan.due_date) < new Date()); }
function statusVariant(s: string) { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string) { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string) { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }
function formatCurrency(n: number) { return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', minimumFractionDigits: 2 }).format(n); }

let searchTimer: ReturnType<typeof setTimeout>;
function search() { clearTimeout(searchTimer); searchTimer = setTimeout(applyFilters, 400); }

function applyFilters() {
    router.get(baseUrl, {
        search:  filters.search || undefined,
        status:  filters.status !== 'all' ? filters.status : undefined,
        library: filters.library !== 'all' ? filters.library : undefined,
    }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(baseUrl, {
        page,
        search:  filters.search || undefined,
        status:  filters.status !== 'all' ? filters.status : undefined,
        library: filters.library !== 'all' ? filters.library : undefined,
    }, { preserveState: true });
}
</script>
