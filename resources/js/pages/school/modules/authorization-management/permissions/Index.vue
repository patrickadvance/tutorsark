<template>
    <SchoolLayout container :title="'Permissions'" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Permissions</h2>
                <p class="text-muted-foreground">View system permissions</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            
                <Input v-model="filters.search" placeholder="Search permissions..." class="col-span-2 w-full sm:max-w-sm" @input="search" />
            
            <Select v-model="filters.default_filter" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by type" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Permissions</SelectItem>
                    <SelectItem value="true">Default Only</SelectItem>
                    <SelectItem value="false">Custom Only</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.has_roles" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by roles" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All</SelectItem>
                    <SelectItem value="true">With Roles</SelectItem>
                    <SelectItem value="false">Without Roles</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.module_filter" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[250px]">
                    <SelectValue placeholder="Filter by module" />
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
                                    Permission Name
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('roles_count')" class="h-auto p-0 font-semibold">
                                    Roles
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Default</TableHead>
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
                        <TableRow v-for="permission in permissions.data" :key="permission.id">
                            <TableCell class="font-medium">
                                <div class="flex items-center space-x-2">
                                    <Badge variant="outline">{{ permission.name }}</Badge>
                                </div>
                            </TableCell>
                            <TableCell>
                                <span class="text-muted-foreground">
                                    {{ permission.description || 'No description' }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary"> {{ permission.roles_count }} roles </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge v-if="permission.is_default" variant="default"> Default </Badge>
                                <span v-else class="text-muted-foreground">-</span>
                            </TableCell>
                            <TableCell>
                                <DateTime :date="permission.created_at" format="datetime" class="text-sm text-muted-foreground" />
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-2">
                                    <Link :href="show.url({ permission: permission.id })">
                                        <Button variant="ghost" size="sm">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div class="flex items-center justify-between">
            <div class="text-sm text-muted-foreground">Showing {{ permissions.from }} to {{ permissions.to }} of {{ permissions.total }} results</div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!permissions.prev_page_url" @click="goToPage(permissions.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!permissions.next_page_url" @click="goToPage(permissions.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { index, show } from '@/routes/school/authorization-management/permissions';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import DateTime from '@/components/DateTime.vue';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { ArrowUpDown, Eye, X } from 'lucide-vue-next';

interface Permission {
    id: number;
    name: string;
    description: string | null;
    roles_count: number;
    is_default: boolean;
    created_at: string;
    updated_at: string;
}

interface Module {
    id: number;
    name: string;
}

interface Props {
    permissions: {
        data: Permission[];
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
        default_filter?: boolean;
        has_roles?: boolean;
        module_filter?: string;
    };
    modules: Module[];
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Permissions', href: '/authorization-management/permissions' },
];

const props = defineProps<Props>();

const filters = reactive({
    search: props.filters.search || '',
    sort: props.filters.sort || 'name',
    direction: props.filters.direction || 'asc',
    default_filter: props.filters.default_filter === true ? 'true' : props.filters.default_filter === false ? 'false' : 'all',
    has_roles: props.filters.has_roles === true ? 'true' : props.filters.has_roles === false ? 'false' : 'all',
    module_filter: props.filters.module_filter || 'all',
});

const hasActiveFilters = computed(() => {
    return filters.search !== '' || filters.default_filter !== 'all' || filters.has_roles !== 'all' || filters.module_filter !== 'all';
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
                default_filter: filters.default_filter === 'all' ? undefined : filters.default_filter === 'true',
                has_roles: filters.has_roles === 'all' ? undefined : filters.has_roles === 'true',
                module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    }, 300);
};

const filter = () => {
    router.get(
        index.url(),
        {
            search: filters.search,
            sort: filters.sort,
            direction: filters.direction,
            default_filter: filters.default_filter === 'all' ? undefined : filters.default_filter === 'true',
            has_roles: filters.has_roles === 'all' ? undefined : filters.has_roles === 'true',
            module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const clearFilters = () => {
    filters.search = '';
    filters.default_filter = 'all';
    filters.has_roles = 'all';
    filters.module_filter = 'all';

    router.get(
        index.url(),
        {
            sort: filters.sort,
            direction: filters.direction,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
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
            default_filter: filters.default_filter === 'all' ? undefined : filters.default_filter === 'true',
            has_roles: filters.has_roles === 'all' ? undefined : filters.has_roles === 'true',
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
            default_filter: filters.default_filter === 'all' ? undefined : filters.default_filter === 'true',
            has_roles: filters.has_roles === 'all' ? undefined : filters.has_roles === 'true',
            module_filter: filters.module_filter !== 'all' ? filters.module_filter : undefined,
            page,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};
</script>
