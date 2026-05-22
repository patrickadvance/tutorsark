<template>
    <SchoolLayout
        container
        :title="`${enrollment.user?.name ?? 'Student'} – Term Invoice`"
        class="space-y-6"
        :breadcrumbs="breadcrumbs"
    >
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Term Invoice</h2>
                    <Badge
                        v-if="invoice"
                        :variant="invoiceStatusVariant(invoice.status)"
                        class="capitalize"
                    >
                        {{ invoice.status_label }}
                    </Badge>
                    <Badge v-else variant="outline" class="text-xs">No Invoice Yet</Badge>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm text-muted-foreground">
                    <span v-if="invoice?.invoice_number" class="font-mono font-semibold text-foreground">{{ invoice.invoice_number }}</span>
                    <span v-if="invoice?.invoice_number" class="opacity-40">·</span>
                    <span>{{ enrollment.user?.name ?? 'Student' }}</span>
                    <span v-if="academicClass" class="opacity-40">·</span>
                    <span v-if="academicClass">{{ academicClass.name }}</span>
                    <span class="opacity-40">·</span>
                    <span>{{ currentTerm.name }}</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    v-if="invoice"
                    :href="downloadUrl"
                    target="_blank"
                    rel="noopener"
                >
                    <Button size="sm" variant="outline">
                        <Download class="mr-1.5 h-3.5 w-3.5" />
                        Download PDF
                    </Button>
                </a>
                <Link
                    v-if="invoice"
                    :href="invoiceShow.url({ fee_invoice: invoice.uuid })"
                >
                    <Button size="sm" variant="outline">
                        <ExternalLink class="mr-1.5 h-3.5 w-3.5" />
                        Full Invoice
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Term tabs + content -->

        <!-- Term tabs + content -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <!-- Term tab bar -->
            <div class="border-b px-1">
                <div class="flex h-11">
                    <Link
                        v-for="term in sessionTerms"
                        :key="term.uuid"
                        :href="feesRoute.url({ academic_student: enrollment.uuid, term: term.uuid })"
                        class="inline-flex h-11 items-center border-b-2 px-4 text-sm transition-colors"
                        :class="term.uuid === currentTerm.uuid
                            ? 'border-primary font-medium text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground'"
                    >
                        {{ term.name }}
                        <span
                            v-if="termFeeCounts[term.uuid]"
                            class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-xs font-normal tabular-nums text-muted-foreground"
                        >
                            {{ termFeeCounts[term.uuid] }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- Summary bar -->
            <div v-if="studentFees.length > 0" class="grid grid-cols-3 divide-x border-b bg-muted/30 sm:grid-cols-5">
                <div class="px-4 py-3">
                    <p class="text-xs text-muted-foreground">Amount Due</p>
                    <p class="font-mono text-sm font-semibold">{{ amountDue }}</p>
                </div>
                <div class="px-4 py-3">
                    <p class="text-xs text-muted-foreground">Paid</p>
                    <p class="font-mono text-sm font-semibold text-green-600">
                        {{ invoice ? formatAmount(invoice.total_paid) : formatAmount(0) }}
                    </p>
                </div>
                <div class="px-4 py-3">
                    <p class="text-xs text-muted-foreground">Balance</p>
                    <p
                        class="font-mono text-sm font-semibold"
                        :class="invoice && Number(invoice.balance) > 0 ? 'text-destructive' : ''"
                    >
                        {{ invoice ? formatAmount(invoice.balance) : amountDue }}
                    </p>
                </div>
                <div class="px-4 py-3 hidden sm:block">
                    <p class="text-xs text-muted-foreground">Discounted</p>
                    <p class="font-mono text-sm font-semibold text-green-600">{{ totalDiscounted }}</p>
                </div>
                <div class="px-4 py-3 hidden sm:block">
                    <p class="text-xs text-muted-foreground">Waived</p>
                    <p class="font-mono text-sm font-semibold text-muted-foreground">{{ totalWaived }}</p>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2">
                <span class="text-xs text-muted-foreground italic">{{ invoice ? '' : 'No invoice yet — generate fees to create one' }}</span>
                <div class="flex gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="optionalFeeStructures.length === 0"
                    @click="openAddOptional"
                >
                    <PlusCircle class="mr-2 h-3.5 w-3.5" />
                    Add Optional Fee
                </Button>
                <Button
                    size="sm"
                    :disabled="generateForm.processing"
                    @click="submitGenerateFees"
                >
                    <Wand2 class="mr-2 h-3.5 w-3.5" />
                    {{ generateForm.processing ? 'Generating…' : 'Generate Fees' }}
                </Button>
                </div>
            </div>

            <!-- Empty state -->
            <div v-if="studentFees.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                No fees for this term yet.
            </div>

            <!-- Unified fee table -->
            <Table v-else>
                <TableHeader>
                    <TableRow>
                        <TableHead>Fee Type</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead class="text-right">Amount</TableHead>
                        <TableHead class="hidden lg:table-cell text-right">Discount</TableHead>
                        <TableHead class="text-right">Net</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="fee in studentFees" :key="fee.uuid">
                        <TableCell class="font-medium">{{ fee.fee_type ?? '—' }}</TableCell>
                        <TableCell>
                            <Badge v-if="fee.is_optional" variant="secondary" class="text-xs">Optional</Badge>
                            <span v-else class="text-xs text-muted-foreground">Mandatory</span>
                        </TableCell>
                        <TableCell class="text-right font-mono">{{ formatAmount(fee.amount) }}</TableCell>
                        <TableCell class="hidden lg:table-cell text-right font-mono">
                            <span v-if="Number(fee.discount_amount) > 0" class="text-green-600">
                                -{{ formatAmount(fee.discount_amount) }}
                            </span>
                            <span v-else class="text-muted-foreground">—</span>
                        </TableCell>
                        <TableCell class="text-right font-mono font-medium">{{ formatAmount(netOf(fee)) }}</TableCell>
                        <TableCell>
                            <Badge v-if="fee.is_waived" variant="outline" class="text-xs">Waived</Badge>
                            <span v-else class="text-xs text-muted-foreground">Active</span>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <!-- Payment history (when invoice exists and has payments) -->
            <template v-if="invoice && invoice.payments.length > 0">
                <div class="border-t px-4 py-3 bg-muted/20">
                    <h4 class="text-sm font-semibold flex items-center gap-2">
                        Payment History
                        <Badge variant="secondary" class="text-xs tabular-nums">{{ invoice.payments.length }}</Badge>
                    </h4>
                </div>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Method</TableHead>
                            <TableHead class="hidden md:table-cell">Reference</TableHead>
                            <TableHead class="text-right">Amount</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="p in invoice.payments" :key="p.uuid">
                            <TableCell class="text-sm">{{ p.payment_date }}</TableCell>
                            <TableCell class="text-sm capitalize">{{ p.payment_method_label }}</TableCell>
                            <TableCell class="hidden md:table-cell text-sm text-muted-foreground font-mono">
                                {{ p.reference_number ?? '—' }}
                            </TableCell>
                            <TableCell class="text-right font-mono text-sm font-semibold text-green-600">
                                {{ formatAmount(p.amount) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </template>
        </div>
    </SchoolLayout>

    <!-- Add Optional Fee Dialog -->
    <Dialog v-model:open="addOptionalDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add Optional Fee</DialogTitle>
                <DialogDescription>
                    {{ currentTerm.name }} — Assign an optional fee to <strong>{{ enrollment.user?.name }}</strong>.
                    Already-assigned fees are skipped.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitAddOptionalFee" class="space-y-4">
                <div class="space-y-1.5">
                    <Label>Optional Fee <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="addOptionalForm.fee_structure_uuid"
                        @update:model-value="(v) => (addOptionalForm.fee_structure_uuid = String(v ?? ''))"
                    >
                        <SelectTrigger :class="{ 'border-destructive': addOptionalForm.errors.fee_structure_uuid }">
                            <SelectValue placeholder="Select optional fee" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in optionalFeeStructures"
                                :key="s.uuid"
                                :value="s.uuid"
                            >
                                {{ s.fee_type?.name ?? '—' }}
                                <span class="text-muted-foreground">· {{ formatAmount(s.amount) }}</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="addOptionalForm.errors.fee_structure_uuid" class="text-xs text-destructive">
                        {{ addOptionalForm.errors.fee_structure_uuid }}
                    </p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="addOptionalDialog = false" :disabled="addOptionalForm.processing">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="addOptionalForm.processing || !addOptionalForm.fee_structure_uuid">
                        {{ addOptionalForm.processing ? 'Adding…' : 'Add Optional Fee' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import {
    fees as feesRoute,
    generateFees,
    optionalFee as optionalFeeRoute,
    show as studentShow,
} from '@/routes/school/student-management/academic-students';
import { show as invoiceShow } from '@/routes/school/fees-management/fee-invoices';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { ExternalLink, PlusCircle, Wand2, Download } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface StudentFeeRow {
    uuid: string;
    amount: string;
    discount_amount: string;
    discount_reason: string | null;
    is_waived: boolean;
    waive_reason: string | null;
    waived_at: string | null;
    fee_type: string | null;
    term: string | null;
    term_position: number;
    is_optional: boolean;
    created_at: string | null;
}

interface OptionalFeeStructure {
    uuid: string;
    amount: string;
    fee_type: { id: number; name: string } | null;
    term: { id: number; name: string } | null;
}

interface Enrollment {
    uuid: string;
    status: string;
    enrolled_at: string | null;
    user: { id: number; name: string; email: string } | null;
}

interface AcademicClass {
    id: number;
    uuid: string;
    name: string;
    session: { id: number; uuid: string; name: string } | null;
}

interface Props {
    enrollment: Enrollment;
    academicClass: AcademicClass | null;
    currentTerm: { id: number; uuid: string; name: string };
    studentFees: StudentFeeRow[];
    optionalFeeStructures: OptionalFeeStructure[];
    sessionTerms: { id: number; uuid: string; name: string; position: number }[];
    termFeeCounts: Record<string, number>;
    invoice: {
        uuid: string;
        invoice_number: string | null;
        status: string;
        status_label: string;
        due_date: string | null;
        total_charged: string;
        total_paid: string;
        balance: string;
        payments: {
            uuid: string;
            amount: string;
            payment_method: string;
            payment_method_label: string;
            payment_date: string;
            reference_number: string | null;
            notes: string | null;
            created_at: string;
        }[];
    } | null;
}

const props = defineProps<Props>();

// ── Download URL ──────────────────────────────────────────────────────────────

const downloadUrl = computed(() =>
    `/student-management/academic-students/${props.enrollment.uuid}/terms/${props.currentTerm.uuid}/fees/download`
);

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
    const items: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Academic Sessions', href: '/session-management/sessions' },
    ];

    if (props.academicClass?.session) {
        items.push({
            title: props.academicClass.session.name,
            href: sessionShow.url({ session: props.academicClass.session.uuid }),
        });
    }

    if (props.academicClass) {
        items.push({
            title: props.academicClass.name,
            href: classShow.url({ academic_class: props.academicClass.uuid }),
        });
        items.push({
            title: 'Students',
            href: studentsIndex.url({ academic_class: props.academicClass.uuid }),
        });
    }

    items.push({
        title: props.enrollment.user?.name ?? 'Student',
        href: studentShow.url({ academic_student: props.enrollment.uuid }),
    });

    items.push({ title: 'Fees', href: '#' });

    return items;
});

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(amount));

const netOf = (fee: StudentFeeRow) =>
    (Number(fee.amount) - Number(fee.discount_amount)).toFixed(2);

const invoiceStatusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'paid':      return 'default';
        case 'partial':   return 'secondary';
        case 'pending':   return 'outline';
        case 'cancelled': return 'destructive';
        default:          return 'outline';
    }
};

const amountDue = computed(() =>
    formatAmount(props.studentFees.filter(f => !f.is_waived).reduce((sum, f) => sum + Number(f.amount) - Number(f.discount_amount), 0)));

const totalDiscounted = computed(() =>
    formatAmount(props.studentFees.filter(f => !f.is_waived).reduce((sum, f) => sum + Number(f.discount_amount), 0)));

const totalWaived = computed(() =>
    formatAmount(props.studentFees.filter(f => f.is_waived).reduce((sum, f) => sum + Number(f.amount), 0)));

// ── Generate Fees ─────────────────────────────────────────────────────────────

const generateForm = useForm<{ term_id: number }>({ term_id: props.currentTerm.id });

const submitGenerateFees = () => {
    generateForm.term_id = props.currentTerm.id;
    generateForm.post(generateFees.url({ academic_student: props.enrollment.uuid }), {
        preserveScroll: true,
    });
};

// ── Add Optional Fee ──────────────────────────────────────────────────────────

const addOptionalDialog = ref(false);
const addOptionalForm = useForm({ fee_structure_uuid: '' });

const openAddOptional = () => {
    addOptionalForm.reset();
    addOptionalDialog.value = true;
};

const submitAddOptionalFee = () => {
    addOptionalForm.post(optionalFeeRoute.url({ academic_student: props.enrollment.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            addOptionalDialog.value = false;
            addOptionalForm.reset();
        },
    });
};

</script>
