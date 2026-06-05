<template>
    <SchoolLayout container title="Role Assignments" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Role Assignments</h2>
                <p class="text-muted-foreground">History of all role assignments across models and contexts</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by name or role…"
                class="col-span-2 w-full sm:max-w-sm"
                @input="search"
            />
            <Select v-model="filters.is_active" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-36">
                    <SelectValue placeholder="State" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All</SelectItem>
                    <SelectItem value="true">Active</SelectItem>
                    <SelectItem value="false">Terminated</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.role" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="Role" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Roles</SelectItem>
                    <SelectItem v-for="r in roles" :key="r.id" :value="String(r.id)">
                        {{ r.name }}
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
                            <TableHead>Assignee</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead>Context</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('start_at')" class="h-auto p-0 font-semibold">
                                    Start Date
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>State</TableHead>
                            <TableHead>Assigned By</TableHead>
                            <TableHead>Terminated By</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('created_at')" class="h-auto p-0 font-semibold">
                                    Created
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="assignments.data.length === 0">
                            <TableCell colspan="9" class="py-12 text-center text-muted-foreground">
                                No role assignments found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="ra in assignments.data" :key="ra.uuid">
                            <TableCell class="font-medium">
                                {{ ra.assignable?.name ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ ra.role?.name ?? '—' }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ ra.context?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ ra.start_at ? new Date(ra.start_at + 'T00:00:00').toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ ra.end_at ? new Date(ra.end_at + 'T00:00:00').toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="ra.is_active ? 'success' : 'outline'">
                                    {{ ra.is_active ? 'Active' : 'Terminated' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ ra.assigned_by?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ ra.terminated_by?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ new Date(ra.created_at).toLocaleDateString() }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="assignments.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ assignments.from }} to {{ assignments.to }} of {{ assignments.total }} assignments
            </div>
            <div class="flex items-center space-x-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!assignments.prev_page_url"
                    @click="goToPage(assignments.current_page - 1)"
                >
                    Previous
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!assignments.next_page_url"
                    @click="goToPage(assignments.current_page + 1)"
                >
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/authorization-management/role-assignments';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import { ArrowUpDown } from 'lucide-vue-next';
import { reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Assignable {
    id: number;
    name?: string;
}

interface Role {
    id: number;
    name: string;
}

interface RoleAssignment {
    uuid: string;
    assignable?: Assignable;
    context?: Assignable;
    role?: Role;
    assigned_by?: { id: number; name: string };
    terminated_by?: { id: number; name: string };
    is_active: boolean;
    start_at?: string;
    end_at?: string;
    created_at: string;
}

interface PaginatedAssignments {
    data: RoleAssignment[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Filters {
    search?: string;
    is_active?: string;
    role?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    assignments: PaginatedAssignments;
    roles: Role[];
    filters: Filters;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Authorization', href: '/authorization-management/roles' },
    { title: 'Role Assignments', href: '/authorization-management/role-assignments' },
];

// ─── Filters ──────────────────────────────────────────────────
const filters = reactive({
    search: props.filters?.search || '',
    is_active: props.filters?.is_active || 'all',
    role: props.filters?.role || 'all',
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
</script>
