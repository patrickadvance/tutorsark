<template>
    <SchoolLayout container title="Hostel Allocations" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Hostel Allocations</h2>
                <p class="text-muted-foreground">All student hostel allocations across the school</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:flex-wrap">
            <Input
                v-model="filters.search"
                placeholder="Search by student name or email..."
                class="w-full sm:max-w-sm"
                @input="applyFilters"
            />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in allocationStatuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.hostel_id" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All Hostels" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Hostels</SelectItem>
                    <SelectItem v-for="h in hostels" :key="h.id" :value="String(h.id)">
                        {{ h.name }}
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
                            <TableHead>Hostel</TableHead>
                            <TableHead>Room</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Term</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!allocations.data.length">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">
                                No allocations found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="row in allocations.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.student?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.student?.email }}</div>
                            </TableCell>
                            <TableCell>{{ row.room?.hostel?.name ?? '—' }}</TableCell>
                            <TableCell>{{ row.room?.room_number ?? '—' }}</TableCell>
                            <TableCell>{{ row.academic_session?.name ?? '—' }}</TableCell>
                            <TableCell>{{ row.term?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(row.status)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getStatusOption(row.status)?.label ?? row.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Button
                                    v-if="canChangeStatus"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7"
                                    title="Change Status"
                                    @click="openStatusChange(row)"
                                >
                                    <ArrowRightLeft class="h-3.5 w-3.5" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="allocations.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ allocations.from }} to {{ allocations.to }} of {{ allocations.total }} allocations
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!allocations.prev_page_url" @click="goToPage(allocations.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!allocations.next_page_url" @click="goToPage(allocations.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <!-- ─── Change Status Dialog ──────────────────────────────────────────────── -->
    <ChangeStatusDialog
        v-if="statusTarget"
        :open="statusDialogOpen"
        :submit-url="allocationsChangeStatus.url({ allocation: statusTarget.uuid })"
        :current-status="statusTarget.status"
        :statuses="allocationStatuses"
        title="Change Allocation Status"
        :description="`Update the status for <strong>${statusTarget.student?.name ?? 'this allocation'}</strong>.`"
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
import { changeStatus as allocationsChangeStatus, index as hostelAllocationsIndex } from '@/routes/school/hostel-management/hostel-allocations';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { ArrowRightLeft, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface HostelRow { id: number; uuid: string; name: string }

interface AllocationRow {
    uuid: string;
    student?: { name: string; email: string } | null;
    room?: {
        room_number: string;
        hostel?: { name: string } | null;
    } | null;
    academic_session?: { name: string } | null;
    term?: { name: string } | null;
    status: string;
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    allocations: Paginated<AllocationRow>;
    allocationStatuses: StatusOption[];
    hostels: HostelRow[];
    canChangeStatus: boolean;
    filters: { search?: string; status?: string; hostel_id?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Hostel Allocations', href: hostelAllocationsIndex.url() },
];

// ─── Filters ─────────────────────────────────────────────────────────────────
const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    hostel_id: props.filters.hostel_id ?? 'all',
});

const hasActiveFilters = computed(() =>
    (filters.search?.trim() ?? '') !== '' ||
    (filters.status !== 'all' && filters.status !== '') ||
    (filters.hostel_id !== 'all' && filters.hostel_id !== '')
);

const applyFilters = () =>
    router.get(hostelAllocationsIndex.url(), {
        search: filters.search || undefined,
        status: filters.status !== 'all' ? filters.status : undefined,
        hostel_id: filters.hostel_id !== 'all' ? filters.hostel_id : undefined,
    }, { preserveState: true, replace: true });

const clearFilters = () => {
    filters.search = '';
    filters.status = 'all';
    filters.hostel_id = 'all';
    router.get(hostelAllocationsIndex.url(), {}, { preserveState: true, replace: true });
};

// ─── Pagination ───────────────────────────────────────────────────────────────
const goToPage = (page: number) =>
    router.get(hostelAllocationsIndex.url(), {
        search: filters.search || undefined,
        status: filters.status !== 'all' ? filters.status : undefined,
        hostel_id: filters.hostel_id !== 'all' ? filters.hostel_id : undefined,
        page,
    }, { preserveState: true });

// ─── Change Status ────────────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusTarget = ref<AllocationRow | null>(null);

const openStatusChange = (row: AllocationRow) => {
    statusTarget.value = row;
    statusDialogOpen.value = true;
};

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getStatusOption = (v: string) => props.allocationStatuses.find((s) => s.value === v);
</script>
