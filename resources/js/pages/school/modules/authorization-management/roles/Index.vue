<template>
    <SchoolLayout container title="Roles Management" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Roles Management</h2>
                <p class="text-muted-foreground">Manage user roles and their permissions</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Create Role
                </Button>
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            
                <Input v-model="filters.search" placeholder="Search roles..." class="col-span-2 w-full sm:max-w-sm" @input="search" />
            
            <Select v-model="filters.permissions_filter" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[200px]">
                    <SelectValue placeholder="Filter by permissions" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Roles</SelectItem>
                    <SelectItem value="with_permissions">With Permissions</SelectItem>
                    <SelectItem value="without_permissions">Without Permissions</SelectItem>
                    <SelectItem value="many_permissions">Many Permissions (5+)</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.module_filter" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[250px]">
                    <SelectValue placeholder="Filter by permission module" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Modules</SelectItem>
                    <SelectItem v-for="module in modules" :key="module.id" :value="module.id.toString()">
                        {{ module.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button variant="outline" @click="clearFilters" v-if="hasActiveFilters" title="Clear Filters">
                <X class="h-4 w-4" />
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Button variant="ghost" @click="sort('name')" class="h-auto p-0 font-semibold">
                                    Role Name
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('permissions_count')" class="h-auto p-0 font-semibold">
                                    Permissions
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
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
                        <TableRow v-for="role in roles.data" :key="role.id">
                            <TableCell class="font-medium">
                                <div class="flex items-center space-x-2">
                                    <Badge variant="outline">{{ role.name }}</Badge>
                                </div>
                            </TableCell>
                            <TableCell>
                                <span class="text-muted-foreground">
                                    {{ role.description || 'No description' }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary"> {{ role.permissions_count }} permissions </Badge>
                            </TableCell>
                            <TableCell>
                                <DateTime :date="role.created_at" format="datetime" class="text-sm text-muted-foreground"/>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-2">
                                    <Link :href="show.url({ role: role.id })">
                                        <Button variant="ghost" size="sm">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Link :href="edit.url({ role: role.id })">
                                        <Button variant="ghost" size="sm">
                                            <Edit class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" @click="deleteRole(role)" :disabled="role.name === 'super-admin'">
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div class="flex items-center justify-between">
            <div class="text-sm text-muted-foreground">Showing {{ roles.from }} to {{ roles.to }} of {{ roles.total }} results</div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!roles.prev_page_url" @click="goToPage(roles.current_page - 1)"> Previous </Button>
                <Button variant="outline" size="sm" :disabled="!roles.next_page_url" @click="goToPage(roles.current_page + 1)"> Next </Button>
            </div>
        </div>

        <!-- Delete Confirmation Dialog -->
        <AlertDialog v-model:open="deleteDialog.show">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Role</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete the role "{{ deleteDialog.role?.name }}"? This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction @click="confirmDelete">Delete</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { index, create, show, edit, destroy } from '@/routes/school/authorization-management/roles';
import DateTime from '@/components/DateTime.vue';

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { ArrowUpDown, Edit, Eye, Plus, Trash2, X } from 'lucide-vue-next';

interface Role {
    id: number;
    name: string;
    description: string | null;
    permissions_count: number;
    created_at: string;
    updated_at: string;
}

interface Module {
    id: number;
    name: string;
}

interface Props {
    roles: {
        data: Role[];
        current_page: number;
        last_page: number;
        from: number;
        to: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search?: string;
        sort?: string;
        direction?: string;
        permissions_filter?: string;
        module_filter?: string;
    };
    modules: Module[];
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Roles', href: '/authorization-management/roles' },
];

const props = defineProps<Props>();

const filters = reactive({
    search: props.filters.search || '',
    sort: props.filters.sort || 'name',
    direction: props.filters.direction || 'asc',
    permissions_filter: props.filters.permissions_filter || 'all',
    module_filter: props.filters.module_filter || 'all',
});

const deleteDialog = reactive({
    show: false,
    role: null as Role | null,
});

let searchTimeout: number | undefined;

const search = () => {
    clearTimeout(searchTimeout);
    searchTimeout = window.setTimeout(() => {
        router.get(
            index.url(),
            {
                search: filters.search,
                sort: filters.sort,
                direction: filters.direction,
                permissions_filter: filters.permissions_filter !== 'all' ? filters.permissions_filter : undefined,
                module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    }, 300);
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }

    router.get(
        index.url(),
        {
            search: filters.search,
            sort: filters.sort,
            direction: filters.direction,
            permissions_filter: filters.permissions_filter !== 'all' ? filters.permissions_filter : undefined,
            module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const goToPage = (page: number) => {
    router.get(
        index.url(),
        {
            search: filters.search,
            sort: filters.sort,
            direction: filters.direction,
            permissions_filter: filters.permissions_filter !== 'all' ? filters.permissions_filter : undefined,
            module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
            page,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const filter = () => {
    router.get(
        index.url(),
        {
            search: filters.search,
            sort: filters.sort,
            direction: filters.direction,
            permissions_filter: filters.permissions_filter !== 'all' ? filters.permissions_filter : undefined,
            module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const clearFilters = () => {
    filters.permissions_filter = 'all';
    filters.module_filter = 'all';
    filter();
};

const hasActiveFilters = computed(() => {
    return filters.permissions_filter !== 'all' || filters.module_filter !== 'all';
});

const deleteRole = (role: Role) => {
    deleteDialog.role = role;
    deleteDialog.show = true;
};

const confirmDelete = () => {
    if (deleteDialog.role) {
        router.delete(destroy.url({ role: deleteDialog.role.id }), {
            preserveScroll: true,
            onSuccess: () => {
                deleteDialog.show = false;
                deleteDialog.role = null;
            },
        });
    }
};
</script>
