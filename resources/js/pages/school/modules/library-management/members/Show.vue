<template>
    <SchoolLayout container :title="member.user?.name ?? 'Member'" class="space-y-4" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ member.user?.name }}</h2>
                <p class="text-sm text-muted-foreground">{{ member.user?.email }}</p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <Badge variant="outline" class="font-mono text-xs">{{ member.membership_number }}</Badge>
                    <Badge variant="secondary" class="capitalize">{{ member.member_type }}</Badge>
                    <Badge :variant="(statusVariant(member.status) as any)">{{ statusLabel(member.status) }}</Badge>
                </div>
            </div>
            <div class="flex shrink-0 gap-2">
                <Button variant="outline" @click="editOpen = true">
                    <Pencil class="mr-2 h-4 w-4" />
                    Edit
                </Button>
                <Button variant="destructive" @click="deleteDialogOpen = true">
                    <Trash2 class="mr-2 h-4 w-4" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Details Card -->
        <Card>
            <CardHeader><CardTitle class="text-base">Membership Details</CardTitle></CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-3 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Library</p>
                        <p>{{ member.library?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Member Type</p>
                        <p class="capitalize">{{ member.member_type }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Status</p>
                        <Badge :variant="(statusVariant(member.status) as any)">{{ statusLabel(member.status) }}</Badge>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Expiry Date</p>
                        <p :class="isExpired ? 'text-red-600 font-medium' : ''">
                            {{ member.membership_expiry_date ? formatDate(member.membership_expiry_date) : 'No expiry' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Registered</p>
                        <p>{{ formatDate(member.created_at) }}</p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Loan History -->
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Loan History</CardTitle>
                <CardDescription>Last {{ member.loans.length }} loans</CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Book</TableHead>
                            <TableHead>Author</TableHead>
                            <TableHead>Issued</TableHead>
                            <TableHead>Due</TableHead>
                            <TableHead>Returned</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Fine</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="member.loans.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No loan history.</TableCell>
                        </TableRow>
                        <TableRow v-for="loan in member.loans" :key="loan.uuid">
                            <TableCell>
                                <div class="font-medium">{{ loan.copy?.book?.title ?? '—' }}</div>
                                <div v-if="loan.copy?.barcode" class="font-mono text-xs text-muted-foreground">{{ loan.copy.barcode }}</div>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ loan.copy?.book?.author ?? '—' }}</TableCell>
                            <TableCell class="text-sm">{{ formatDate(loan.issued_at) }}</TableCell>
                            <TableCell>
                                <span :class="isLoanOverdue(loan) ? 'font-semibold text-red-600' : 'text-sm'">
                                    {{ formatDate(loan.due_date) }}
                                </span>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ loan.returned_at ? formatDate(loan.returned_at) : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(loanStatusVariant(loan.status) as any)">{{ loan.status }}</Badge>
                            </TableCell>
                            <TableCell>
                                <span
                                    v-if="loan.fine_amount > 0"
                                    :class="loan.fine_waived ? 'line-through text-muted-foreground text-xs' : loan.fine_paid ? 'text-green-600 text-xs' : 'text-red-600 text-xs font-medium'"
                                >
                                    {{ formatCurrency(loan.fine_amount) }}
                                </span>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </SchoolLayout>

    <!-- Delete Confirm -->
    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Remove Member</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to remove <strong>{{ member.user?.name }}</strong> from the library? This action cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="deleteMember">Remove</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>

    <!-- Edit Dialog -->
    <Dialog :open="editOpen" @update:open="editOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Edit Member</DialogTitle>
                <DialogDescription>Update membership details for {{ member.user?.name }}.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label>Member Type <span class="text-destructive">*</span></Label>
                    <Select v-model="form.member_type">
                        <SelectTrigger><SelectValue placeholder="Select type" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="student">Student</SelectItem>
                            <SelectItem value="staff">Staff</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.member_type" />
                </div>
                <div class="space-y-1.5">
                    <Label>Status <span class="text-destructive">*</span></Label>
                    <Select v-model="form.status">
                        <SelectTrigger><SelectValue placeholder="Select status" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="active">Active</SelectItem>
                            <SelectItem value="suspended">Suspended</SelectItem>
                            <SelectItem value="expired">Expired</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.status" />
                </div>
                <div class="space-y-1.5">
                    <Label>Membership Expiry</Label>
                    <Input v-model="form.membership_expiry_date" type="date" />
                    <InputError :message="form.errors.membership_expiry_date" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="editOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="save">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface BookCopy { barcode: string; }
interface Book { title: string; author: string; }
interface Loan {
    uuid: string;
    status: string;
    issued_at: string;
    due_date: string;
    returned_at: string | null;
    fine_amount: number;
    fine_waived: boolean;
    fine_paid: boolean;
    copy?: (BookCopy & { book?: Book }) | null;
}

interface LibraryMember {
    uuid: string;
    member_type: string;
    membership_number: string;
    membership_expiry_date: string | null;
    status: string;
    created_at: string;
    user: { name: string; email: string } | null;
    library?: { name: string } | null;
    loans: Loan[];
}

const props = defineProps<{ member: LibraryMember }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: 'Members', href: '/library-management/members' },
    { title: props.member.user?.name ?? 'Member', href: '#' },
];

const editOpen = ref(false);
const deleteDialogOpen = ref(false);

const form = useForm({
    member_type: props.member.member_type,
    status: props.member.status,
    membership_expiry_date: props.member.membership_expiry_date ?? '',
});

function save() {
    form.patch(`/library-management/members/${props.member.uuid}`, {
        onSuccess: () => { editOpen.value = false; },
    });
}

function deleteMember() {
    router.delete(`/library-management/members/${props.member.uuid}`, {
        onSuccess: () => { deleteDialogOpen.value = false; },
    });
}

const isExpired = computed(() => {
    if (!props.member.membership_expiry_date) return false;
    return new Date(props.member.membership_expiry_date) < new Date();
});

const loanStatusVariants: Record<string, string> = {
    issued: 'outline',
    returned: 'success',
    overdue: 'destructive',
    lost: 'secondary',
};

function loanStatusVariant(s: string) { return loanStatusVariants[s] ?? 'outline'; }

function isLoanOverdue(loan: Loan) {
    return loan.status === 'overdue' || (loan.status === 'issued' && new Date(loan.due_date) < new Date());
}

function statusVariant(s: string) {
    const map: Record<string, string> = { active: 'success', suspended: 'destructive', expired: 'secondary' };
    return map[s] ?? 'outline';
}

function statusLabel(s: string) {
    const map: Record<string, string> = { active: 'Active', suspended: 'Suspended', expired: 'Expired' };
    return map[s] ?? s;
}

function formatDate(d: string | null) {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatCurrency(amount: number) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 }).format(amount);
}
</script>
