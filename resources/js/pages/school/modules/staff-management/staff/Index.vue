<template>
    <SchoolLayout container title="Staff Profiles" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Staff Profiles</h2>
                <p class="text-muted-foreground">Manage school staff members and their departments</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Staff
            </Button>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            
                <Input v-model="filters.search" placeholder="Search by name, email, or staff no…" class="col-span-2 w-full sm:max-w-sm" @input="search" />
            
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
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
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Employment" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in employmentTypes" :key="t.value" :value="t.value">
                        {{ t.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.department" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Department" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Departments</SelectItem>
                    <SelectItem v-for="d in departments" :key="d.id" :value="String(d.id)">
                        {{ d.name }}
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
                                <Button variant="ghost" @click="sort('staff_number')" class="h-auto p-0 font-semibold">
                                    Staff No
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Employment</TableHead>
                            <TableHead>Departments</TableHead>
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
                            <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                No staff profiles found. Add the first one.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="sp in staffProfiles.data" :key="sp.uuid">
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ sp.staff_number || '—' }}</Badge>
                            </TableCell>
                            <TableCell class="font-medium">{{ sp.user?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ sp.user?.email ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ employmentLabel(sp.employment_type) }}</Badge>
                            </TableCell>
                            <TableCell>
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-for="dept in sp.user?.departments" :key="dept.id" variant="outline" class="text-xs">
                                        {{ dept.code || dept.name }}
                                    </Badge>
                                    <span v-if="!sp.user?.departments?.length" class="text-muted-foreground">—</span>
                                </div>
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
                                <div class="flex justify-end gap-1">
                                    <Link :href="show.url({ staff: sp.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(sp)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="openStatusDialog(sp)">
                                                <RefreshCw class="mr-2 h-4 w-4" />
                                                Change Status
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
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
                Showing {{ staffProfiles.from }} to {{ staffProfiles.to }} of {{ staffProfiles.total }} staff profiles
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
    </SchoolLayout>

    <!-- Dialog for create / edit -->
    <StaffFormDialog
        v-model:open="dialogOpen"
        :employment-types="employmentTypes"
        :departments="departments"
        :staff-profile="editingStaff ?? undefined"
    />

    <!-- Status change dialog -->
    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ staff: statusStaff?.uuid ?? '' })"
        :current-status="statusStaff?.status ?? ''"
        :statuses="statuses"
        :initial-status="statusInitial"
        title="Change Staff Status"
        :description="`Update the status for <strong>${statusStaff?.user?.name ?? 'this staff member'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { index, show } from '@/routes/school/staff-management/staff';
import { changeStatus } from '@/routes/school/staff-management/staff';
import StaffFormDialog from './partials/StaffFormDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit, Eye, MoreHorizontal, Plus, RefreshCw } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface User {
    id: number;
    name: string;
    email: string;
    departments?: Department[];
}

interface Department {
    id: number;
    uuid: string;
    name: string;
    code?: string;
}

interface StaffProfile {
    uuid: string;
    user_id: number;
    staff_number?: string;
    employment_type: string;
    status: string;
    date_employed?: string;
    probation_ends_at?: string;
    notes?: string;
    user?: User;
    created_at: string;
    updated_at: string;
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
    department?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    staffProfiles: PaginatedStaffProfiles;
    statuses: SelectOption[];
    employmentTypes: SelectOption[];
    departments: Department[];
    filters: Filters;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff-management/staff' },
];

// ─── Filters ──────────────────────────────────────────────────
const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
    employment_type: props.filters?.employment_type || 'all',
    department: props.filters?.department || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(index.url(), filters, { preserveState: true, replace: true });
    }, 300);
};

const filter = () => {
    router.get(index.url(), filters, { preserveState: true, replace: true });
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
    router.get(index.url(), { ...filters, page }, { preserveState: true });
};

// ─── Dialog ───────────────────────────────────────────────────
const dialogOpen = ref(false);
const editingStaff = ref<StaffProfile | null>(null);

const openCreate = () => {
    editingStaff.value = null;
    dialogOpen.value = true;
};

const openEdit = (sp: StaffProfile) => {
    editingStaff.value = sp;
    dialogOpen.value = true;
};

// ─── Status Changes ─────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusStaff = ref<StaffProfile | null>(null);
const statusInitial = ref('');

const openStatusDialog = (sp: StaffProfile, initial = '') => {
    statusStaff.value = sp;
    statusInitial.value = initial;
    statusDialogOpen.value = true;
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
