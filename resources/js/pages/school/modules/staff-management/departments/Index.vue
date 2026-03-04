<template>
    <SchoolLayout container title="Departments" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">Departments</h2>
                <p class="text-muted-foreground">Manage school departments</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Department
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex items-center space-x-2">
            <div class="flex-1">
                <Input v-model="filters.search" placeholder="Search departments…" class="max-w-sm" @input="search" />
            </div>
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-[180px]">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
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
                                <Button variant="ghost" @click="sort('name')" class="h-auto p-0 font-semibold">
                                    Name
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>Staff</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('created_at')" class="h-auto p-0 font-semibold">
                                    Created
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="departments.data.length === 0">
                            <TableCell colspan="7" class="py-12 text-center text-muted-foreground">
                                No departments found. Create the first one.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="dept in departments.data" :key="dept.uuid">
                            <TableCell class="font-medium">{{ dept.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ dept.code || '—' }}</Badge>
                            </TableCell>
                            <TableCell class="max-w-[250px] truncate text-muted-foreground">
                                {{ dept.description || '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ dept.staff_count ?? 0 }}</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(dept.status)">
                                    {{ statusLabel(dept.status) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ new Date(dept.created_at).toLocaleDateString() }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="show.url({ department: dept.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(dept)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem class="text-destructive" @click="deleteDept(dept)">
                                                <Trash2 class="mr-2 h-4 w-4" />
                                                Delete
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
        <div v-if="departments.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ departments.from }} to {{ departments.to }} of {{ departments.total }} departments
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!departments.prev_page_url" @click="goToPage(departments.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!departments.next_page_url" @click="goToPage(departments.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <!-- Dialog for create / edit -->
    <DepartmentFormDialog
        v-model:open="dialogOpen"
        :statuses="statuses"
        :department="editingDept ?? undefined"
    />
</template>

<script setup lang="ts">
import { index, show, destroy } from '@/routes/school/staff-management/departments';
import DepartmentFormDialog from './partials/DepartmentFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit, Eye, MoreHorizontal, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface Department {
    uuid: string;
    name: string;
    code?: string;
    description?: string;
    status: string;
    users_count?: number;
    staff_count?: number;
    created_at: string;
}

interface PaginatedDepartments {
    data: Department[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface StatusOption {
    value: string;
    label: string;
}

interface Filters {
    search?: string;
    status?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    departments: PaginatedDepartments;
    statuses: StatusOption[];
    filters: Filters;
}

const props = defineProps<Props>();

// ─── Filters ──────────────────────────────────────────────────
const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
    sort: props.filters?.sort || 'name',
    direction: props.filters?.direction || 'asc',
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
const editingDept = ref<Department | null>(null);

const openCreate = () => {
    editingDept.value = null;
    dialogOpen.value = true;
};

const openEdit = (dept: Department) => {
    editingDept.value = dept;
    dialogOpen.value = true;
};

// ─── Delete ───────────────────────────────────────────────────
const deleteDept = (dept: Department) => {
    if (confirm(`Delete "${dept.name}"? This action can be undone by an administrator.`)) {
        router.delete(destroy.url({ department: dept.uuid }), { preserveScroll: true });
    }
};

// ─── Status helpers ───────────────────────────────────────────
const statusVariant = (status: string) => {
    const map: Record<string, string> = { active: 'default', inactive: 'secondary', archived: 'outline' };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'outline';
};

const statusLabel = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return s?.label ?? status;
};
</script>
