<template>
    <SchoolLayout container :title="`${schedule.transport_route?.name ?? 'Schedule'} — Enrollments`" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ─── Schedule context banner ───────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>
            <div class="relative flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <Bus class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold leading-tight">{{ schedule.transport_route?.name }}</span>
                            <Badge v-if="schedule.transport_route?.code" variant="outline" class="font-mono text-xs">
                                {{ schedule.transport_route.code }}
                            </Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ schedule.academic_session?.name }} · {{ schedule.term?.name }}<template v-if="schedule.vehicle?.name"> · {{ schedule.vehicle.name }}</template>
                        </p>
                    </div>
                </div>
                <Button v-if="canCreate" size="sm" @click="openCreate">
                    <UserPlus class="mr-1.5 h-3.5 w-3.5" />
                    Enroll
                </Button>
            </div>
        </div>

        <!-- ─── Enrollments table ──────────────────────────────────────────────── -->
        <Card>
            <CardContent class="p-0">
                <div v-if="!enrollments.data.length" class="py-16 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <Users class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="text-sm font-medium">No enrollments yet</p>
                    <p class="text-xs text-muted-foreground">Enrolled students and staff will appear here.</p>
                </div>
                <Table v-else>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Person</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Pickup Address</TableHead>
                            <TableHead>Invoice</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Amount</TableHead>
                            <TableHead class="w-16" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="row in enrollments.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.user?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.user?.email }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getTypeOption(row.schedule_type)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getTypeOption(row.schedule_type)?.label ?? row.schedule_type }}
                                </Badge>
                            </TableCell>
                            <TableCell class="max-w-48">
                                <template v-if="row.pickup_address">
                                    <p class="truncate text-sm">{{ row.pickup_address.address }}</p>
                                    <p class="truncate text-xs text-muted-foreground">
                                        {{ [row.pickup_address.city, row.pickup_address.state].filter(Boolean).join(', ') }}
                                    </p>
                                </template>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <template v-if="row.invoice_item?.invoice">
                                    <Badge
                                        :variant="row.invoice_item.invoice.status === 'paid' ? 'success' : row.invoice_item.invoice.status === 'overdue' ? 'destructive' : 'secondary'"
                                        class="text-xs capitalize"
                                    >
                                        {{ row.invoice_item.invoice.status }}
                                    </Badge>
                                </template>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getEnrollmentStatusOption(row.status)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getEnrollmentStatusOption(row.status)?.label ?? row.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="font-medium">
                                {{ formatAmount(row.amount) }}
                            </TableCell>
                            <TableCell>
                                <div class="flex gap-1">
                                    <Button variant="ghost" size="icon" class="h-7 w-7" as-child>
                                        <Link :href="enrollmentShow.url(row)">
                                            <Eye class="h-3.5 w-3.5" />
                                        </Link>
                                    </Button>
                                    <Button
                                        v-if="canChangeStatus"
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7"
                                        @click="openStatusChange(row)"
                                    >
                                        <ArrowRightLeft class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- ─── Pagination ─────────────────────────────────────────────────────── -->
        <div v-if="enrollments.total > enrollments.data.length" class="flex justify-center gap-2">
            <Button variant="outline" size="sm" :disabled="!enrollments.prev_page_url" @click="goToPage(enrollments.current_page - 1)">
                Previous
            </Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">
                {{ enrollments.from }}–{{ enrollments.to }} of {{ enrollments.total }}
            </span>
            <Button variant="outline" size="sm" :disabled="!enrollments.next_page_url" @click="goToPage(enrollments.current_page + 1)">
                Next
            </Button>
        </div>

    </SchoolLayout>

    <!-- ─── Create Enrollment Dialog ──────────────────────────────────────────── -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Enroll Person</DialogTitle>
                <DialogDescription>
                    Add a student or staff member to this transport schedule.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <!-- Person search / select -->
                <div class="space-y-1.5">
                    <Label>Person <span class="text-destructive">*</span></Label>
                    <Select v-model="form.user_id">
                        <SelectTrigger>
                            <SelectValue placeholder="Search and select..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="u in users" :key="u.id" :value="String(u.id)">
                                {{ u.name }}
                                <span class="text-muted-foreground"> — {{ u.email }}</span>
                                <Badge v-if="u.is_enrolled" variant="outline" class="ml-1 text-[10px]">enrolled</Badge>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.user_id" />
                </div>

                <!-- Schedule type -->
                <div class="space-y-1.5">
                    <Label>Schedule Type <span class="text-destructive">*</span></Label>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="st in scheduleTypes"
                            :key="st.value"
                            type="button"
                            :class="[
                                'rounded-lg border px-3 py-2.5 text-center text-sm transition-colors',
                                form.schedule_type === st.value
                                    ? 'border-primary bg-primary/10 font-medium text-primary'
                                    : 'hover:bg-muted/60',
                            ]"
                            @click="form.schedule_type = st.value"
                        >
                            {{ st.label }}
                            <p class="mt-0.5 text-[11px] text-muted-foreground">{{ formatAmount(getPriceForType(st.value)) }}</p>
                        </button>
                    </div>
                    <InputError :message="form.errors.schedule_type" />
                </div>

                <!-- Pickup / drop-off address -->
                <div class="rounded-lg border border-dashed bg-muted/30 px-3 py-2 text-xs text-muted-foreground">
                    The person's primary address will be used as the pickup address. You can change it on the enrollment page after saving.
                </div>

                <!-- Due date -->
                <div class="space-y-1.5">
                    <Label>Invoice Due Date <span class="text-xs font-normal text-muted-foreground">(optional)</span></Label>
                    <Input v-model="form.due_date" type="date" />
                    <InputError :message="form.errors.due_date" />
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label>Notes</Label>
                    <Textarea v-model="form.notes" placeholder="Optional notes..." rows="2" />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Enrolling…' : 'Enroll' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- ─── Change Status Dialog ──────────────────────────────────────────────── -->
    <ChangeStatusDialog
        v-if="statusTarget"
        :open="statusDialogOpen"
        :submit-url="enrollmentsChangeStatus.url({ transport_schedule: schedule, enrollment: statusTarget })"
        :current-status="statusTarget.status"
        :statuses="enrollmentStatuses"
        title="Change Enrollment Status"
        :description="`Update the status for <strong>${statusTarget.user?.name ?? 'this enrollment'}</strong>.`"
        @update:open="statusDialogOpen = $event"
    />
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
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
import { index as enrollmentsIndex, store as enrollmentsStore } from '@/routes/school/transport-management/enrollments';
import { show as enrollmentShow } from '@/routes/school/transport-management/transport-enrollments';
import { changeStatus as enrollmentsChangeStatus } from '@/routes/school/transport-management/transport-schedules/enrollments';
import { index as termsIndex, show as termShow } from '@/routes/school/session-management/terms';
import { show as scheduleShow } from '@/routes/school/transport-management/transport-schedules';
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRightLeft, Bus, Eye, Loader2, UserPlus, Users } from 'lucide-vue-next';
import { ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface ScheduleOption { value: string; label: string; variant?: string }

interface UserRow {
    id: number;
    name: string;
    email: string;
    is_enrolled: boolean;
}

interface EnrollmentRow {
    uuid: string;
    user?: { id: number; name: string; email: string } | null;
    schedule_type: string;
    pickup_address?: { address: string; city?: string; state?: string } | null;
    amount: string | number;
    status: string;
    is_active: boolean;
    notes?: string | null;
    invoice_item?: {
        invoice?: { uuid: string; status: string } | null;
    } | null;
}

interface PriceRow { schedule_type: string; amount: string | number }

interface Schedule {
    uuid: string;
    academic_session?: { name: string } | null;
    term?: { id: number; uuid: string; name: string } | null;
    transport_route?: { name: string; code?: string | null } | null;
    vehicle?: { name: string } | null;
    prices: PriceRow[];
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    schedule: Schedule;
    enrollments: Paginated<EnrollmentRow>;
    users: UserRow[];
    scheduleTypes: ScheduleOption[];
    enrollmentStatuses: StatusOption[];
    enrolledCount: number;
    capacity: number;
    canCreate: boolean;
    canEdit: boolean;
    canChangeStatus: boolean;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Terms', href: termsIndex.url() },
    { title: props.schedule.term?.name ?? 'Term', href: termShow.url(props.schedule.term ?? '') },
    { title: 'Transport Schedules', href: termTransportSchedulesIndex.url(props.schedule.term ?? '') },
    { title: props.schedule.transport_route?.name ?? 'Schedule', href: scheduleShow.url(props.schedule) },
    { title: 'Enrollments', href: '#' },
];

// ─── Create dialog ────────────────────────────────────────────────────────────
const dialogOpen = ref(false);

const form = useForm({
    user_id:       '',
    schedule_type: '',
    due_date:      '',
    notes:         '',
});

const openCreate = () => {
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    form
        .transform((d) => ({
            user_id:       d.user_id,
            schedule_type: d.schedule_type,
            due_date:      d.due_date || null,
            notes:         d.notes   || null,
        }))
        .post(enrollmentsStore.url(props.schedule), {
            preserveScroll: true,
            onSuccess: () => { dialogOpen.value = false; },
        });
};

// ─── Change Status dialog ─────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusTarget = ref<EnrollmentRow | null>(null);

const openStatusChange = (row: EnrollmentRow) => {
    statusTarget.value = row;
    statusDialogOpen.value = true;
};

// ─── Pagination ───────────────────────────────────────────────────────────────
const goToPage = (page: number) =>
    router.get(enrollmentsIndex.url(props.schedule), { page }, { preserveState: true });

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getTypeOption = (v: string) => props.scheduleTypes.find((s: ScheduleOption) => s.value === v);
const getEnrollmentStatusOption = (v: string) => props.enrollmentStatuses.find((s) => s.value === v);
const getPriceForType = (type: string) => {
    const p = props.schedule.prices?.find((pr) => pr.schedule_type === type);
    return p ? Number(p.amount) : 0;
};
const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>
