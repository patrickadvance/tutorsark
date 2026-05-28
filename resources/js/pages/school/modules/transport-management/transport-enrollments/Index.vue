<template>
    <SchoolLayout container title="Transport Enrollments" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Transport Enrollments</h2>
                <p class="text-muted-foreground">All student and staff transport enrollments</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:flex-wrap">
            <Input
                v-model="filters.search"
                placeholder="Search by name or email..."
                class="w-full sm:max-w-sm"
                @input="applyFilters"
            />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in enrollmentStatuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.schedule_type" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Types" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in scheduleTypes" :key="t.value" :value="t.value">
                        {{ t.label }}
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
                            <TableHead>Type</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Amount</TableHead>
                            <TableHead>Vehicle</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!enrollments.data.length">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">
                                No enrollments found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="row in enrollments.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.user?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.user?.email }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="font-medium text-sm">{{ row.schedule?.transport_route?.name ?? '—' }}</div>
                                <div v-if="row.schedule?.transport_route?.code" class="text-xs font-mono text-muted-foreground">
                                    {{ row.schedule.transport_route.code }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">{{ row.schedule?.term?.name ?? '—' }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getTypeOption(row.schedule_type)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getTypeOption(row.schedule_type)?.label ?? row.schedule_type }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(row.status)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getStatusOption(row.status)?.label ?? row.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="font-medium text-sm">
                                {{ formatAmount(row.amount) }}
                            </TableCell>
                            <TableCell class="text-sm">
                                {{ row.schedule?.vehicle?.name ?? '—' }}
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

        <div v-if="enrollments.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ enrollments.from }} to {{ enrollments.to }} of {{ enrollments.total }} enrollments
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!enrollments.prev_page_url" @click="goToPage(enrollments.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!enrollments.next_page_url" @click="goToPage(enrollments.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <!-- ─── Change Status Dialog ──────────────────────────────────────────────── -->
    <ChangeStatusDialog
        v-if="statusTarget"
        :open="statusDialogOpen"
        :submit-url="enrollmentsChangeStatus.url({ transport_schedule: statusTarget.schedule?.uuid ?? '', enrollment: statusTarget })"
        :current-status="statusTarget.status"
        :statuses="enrollmentStatuses"
        title="Change Enrollment Status"
        :description="`Update the status for <strong>${statusTarget.user?.name ?? 'this enrollment'}</strong>.`"
        @update:open="statusDialogOpen = $event"
    />
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { changeStatus as enrollmentsChangeStatus } from '@/routes/school/transport-management/transport-schedules/enrollments';
import { show as enrollmentShow } from '@/routes/school/transport-management/transport-enrollments';
import { index as transportEnrollmentsIndex } from '@/routes/school/transport-management/transport-enrollments';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ArrowRightLeft, Eye, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface ScheduleOption { value: string; label: string; variant?: string }

interface EnrollmentRow {
    uuid: string;
    user?: { name: string; email: string } | null;
    schedule?: {
        uuid: string;
        transport_route?: { name: string; code?: string | null } | null;
        term?: { name: string } | null;
        vehicle?: { name: string } | null;
    } | null;
    schedule_type: string;
    amount: string | number;
    status: string;
    is_active: boolean;
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    enrollments: Paginated<EnrollmentRow>;
    scheduleTypes: ScheduleOption[];
    enrollmentStatuses: StatusOption[];
    canChangeStatus: boolean;
    filters: { search?: string; status?: string; schedule_type?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport Enrollments', href: transportEnrollmentsIndex.url() },
];

// ─── Filters ─────────────────────────────────────────────────────────────────
const filters = reactive({
    search:        props.filters.search ?? '',
    status:        props.filters.status ?? 'all',
    schedule_type: props.filters.schedule_type ?? 'all',
});

const hasActiveFilters = computed(() =>
    (filters.search?.trim() ?? '') !== '' ||
    (filters.status !== 'all' && filters.status !== '') ||
    (filters.schedule_type !== 'all' && filters.schedule_type !== '')
);

const applyFilters = () =>
    router.get(transportEnrollmentsIndex.url(), {
        search:        filters.search || undefined,
        status:        filters.status !== 'all' ? filters.status : undefined,
        schedule_type: filters.schedule_type !== 'all' ? filters.schedule_type : undefined,
    }, { preserveState: true, replace: true });

const clearFilters = () => {
    filters.search        = '';
    filters.status        = 'all';
    filters.schedule_type = 'all';
    router.get(transportEnrollmentsIndex.url(), {}, { preserveState: true, replace: true });
};

// ─── Pagination ───────────────────────────────────────────────────────────────
const goToPage = (page: number) =>
    router.get(transportEnrollmentsIndex.url(), {
        search:        filters.search || undefined,
        status:        filters.status !== 'all' ? filters.status : undefined,
        schedule_type: filters.schedule_type !== 'all' ? filters.schedule_type : undefined,
        page,
    }, { preserveState: true });

// ─── Change Status ────────────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusTarget = ref<EnrollmentRow | null>(null);

const openStatusChange = (row: EnrollmentRow) => {
    statusTarget.value = row;
    statusDialogOpen.value = true;
};

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getTypeOption   = (v: string) => props.scheduleTypes.find((s) => s.value === v);
const getStatusOption = (v: string) => props.enrollmentStatuses.find((s) => s.value === v);
const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>
