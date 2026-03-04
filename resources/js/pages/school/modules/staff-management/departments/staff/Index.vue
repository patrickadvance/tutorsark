<template>
    <SchoolLayout container :title="`${department.name} — Staff`" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-muted-foreground">
                    <Link :href="deptIndex.url()" class="hover:underline">Departments</Link>
                    <span class="mx-1">/</span>
                    <Link :href="deptShow.url({ department: department.uuid })" class="hover:underline">{{ department.name }}</Link>
                    <span class="mx-1">/</span>
                    <span>Staff</span>
                </p>
                <h2 class="text-3xl font-bold tracking-tight">{{ department.name }} — Staff</h2>
                <p class="text-muted-foreground">Staff members assigned to this department</p>
            </div>
            <div class="flex items-center gap-2">
                <Button @click="attachDialogOpen = true">
                    <UserPlus class="mr-2 h-4 w-4" />
                    Add Staff
                </Button>
                <Link :href="deptShow.url({ department: department.uuid })">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back to Department
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex-1">
                <Input v-model="filters.search" placeholder="Search by name, email, or staff no…" class="max-w-sm" @input="search" />
            </div>
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.employment_type" @update:model-value="filter">
                <SelectTrigger class="w-40">
                    <SelectValue placeholder="Employment" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in employmentTypes" :key="t.value" :value="t.value">
                        {{ t.label }}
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
                            <TableHead>
                                <Button variant="ghost" @click="sort('staff_no')" class="h-auto p-0 font-semibold">
                                    Staff No
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Employment</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('date_employed')" class="h-auto p-0 font-semibold">
                                    Date Employed
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="staffProfiles.data.length === 0">
                            <TableCell colspan="7" class="py-12 text-center text-muted-foreground">
                                No staff members found in this department.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="sp in staffProfiles.data" :key="sp.uuid">
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ sp.staff_no || '—' }}</Badge>
                            </TableCell>
                            <TableCell class="font-medium">{{ sp.user?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ sp.user?.email ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ employmentLabel(sp.employment_type) }}</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(sp.status)">
                                    {{ statusLabel(sp.status) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ sp.date_employed ? new Date(sp.date_employed).toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="staffShow.url({ staff: sp.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Change status"
                                        @click="openStatusDialog(sp)"
                                    >
                                        <RefreshCw class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="staffProfiles.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ staffProfiles.from }} to {{ staffProfiles.to }} of {{ staffProfiles.total }} staff members
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!staffProfiles.prev_page_url" @click="goToPage(staffProfiles.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!staffProfiles.next_page_url" @click="goToPage(staffProfiles.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>

        <!-- Attach Staff Dialog -->
        <AttachStaffDialog v-model:open="attachDialogOpen" :department="department" />

        <!-- Status Change Dialog -->
        <StatusChangeDialog
            v-model:open="statusDialogOpen"
            :statuses="statuses"
            :staff-profile="statusTarget ?? undefined"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as deptIndex, show as deptShow } from '@/routes/school/staff-management/departments';
import { index as deptStaffIndex } from '@/routes/school/staff-management/departments/staff';
import { show as staffShow } from '@/routes/school/staff-management/staff';
import AttachStaffDialog from './partials/AttachStaffDialog.vue';
import StatusChangeDialog from '../../staff/partials/StatusChangeDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpDown, Eye, RefreshCw, UserPlus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
}

interface Department {
    uuid: string;
    name: string;
    code?: string;
}

interface StaffProfile {
    uuid: string;
    staff_no?: string;
    employment_type: string;
    status: string;
    date_employed?: string;
    user?: User;
}

interface PaginatedStaffProfiles {
    data: StaffProfile[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface SelectOption {
    value: string;
    label: string;
}

interface Filters {
    search?: string;
    status?: string;
    employment_type?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    department: Department;
    staffProfiles: PaginatedStaffProfiles;
    statuses: SelectOption[];
    employmentTypes: SelectOption[];
    filters: Filters;
}

const props = defineProps<Props>();

// ─── Dialog state ─────────────────────────────────────────────
const attachDialogOpen = ref(false);
const statusDialogOpen = ref(false);
const statusTarget = ref<StaffProfile | null>(null);

const openStatusDialog = (sp: StaffProfile) => {
    statusTarget.value = sp;
    statusDialogOpen.value = true;
};

// ─── Filters ──────────────────────────────────────────────────
const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
    employment_type: props.filters?.employment_type || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

const currentUrl = () => deptStaffIndex.url({ department: props.department.uuid });

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(currentUrl(), filters, { preserveState: true, replace: true });
    }, 300);
};

const filter = () => {
    router.get(currentUrl(), filters, { preserveState: true, replace: true });
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    filter();
};

const goToPage = (page: number) => {
    router.get(currentUrl(), { ...filters, page }, { preserveState: true });
};

// ─── Status helpers ───────────────────────────────────────────
const statusVariant = (status: string) => {
    const map: Record<string, string> = { active: 'default', 'on-leave': 'secondary', suspended: 'destructive', terminated: 'outline', resigned: 'outline' };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline';
};

const statusLabel = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return s?.label ?? status;
};

const employmentLabel = (type: string) => {
    const t = props.employmentTypes.find(opt => opt.value === type);
    return t?.label ?? type;
};
</script>
