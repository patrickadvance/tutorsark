<template>
    <SchoolLayout container title="Grading Systems" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Grading Systems</h2>
                <p class="text-muted-foreground">Manage grading systems and their grade scales</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Grading System
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search grading systems..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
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
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('name')">
                                    Name <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Scales</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="gradingSystems.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                No grading systems found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="gs in gradingSystems.data" :key="gs.uuid">
                            <TableCell class="font-medium">{{ gs.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ gs.scales_count }} scales</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="gs.is_active ? 'default' : 'secondary'">
                                    {{ gs.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden max-w-xs truncate text-muted-foreground md:table-cell">
                                {{ gs.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="show.url({ grading_system: gs.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Link :href="edit.url({ grading_system: gs.uuid })">
                                        <Button variant="ghost" size="sm" title="Edit">
                                            <Edit2 class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger as-child>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem class="text-red-600" @click="deleteSystem(gs)">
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
        <div v-if="gradingSystems.total > gradingSystems.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ gradingSystems.from }}–{{ gradingSystems.to }} of {{ gradingSystems.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="gradingSystems.prev_page_url" :href="gradingSystems.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="gradingSystems.next_page_url" :href="gradingSystems.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, create, show, edit, destroy } from '@/routes/school/result-management/grading-systems';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit2, Eye, MoreHorizontal, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

interface GradingSystem {
    uuid: string;
    name: string;
    description?: string;
    is_active: boolean;
    scales_count: number;
}

interface PaginatedGradingSystems {
    data: GradingSystem[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    gradingSystems: PaginatedGradingSystems;
    filters: { search?: string; status?: string; sort?: string; direction?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Grading Systems', href: '/result-management/grading-systems' },
];

const props = defineProps<Props>();

const filters = reactive({
    search:    props.filters?.search || '',
    status:    props.filters?.status || 'all',
    sort:      props.filters?.sort || 'name',
    direction: props.filters?.direction || 'asc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    applyFilters();
};

const applyFilters = () => {
    router.get(index.url(), {
        search:    filters.search || undefined,
        status:    filters.status !== 'all' ? filters.status : undefined,
        sort:      filters.sort,
        direction: filters.direction,
    }, { preserveState: true, replace: true });
};

const deleteSystem = (gs: GradingSystem) => {
    if (confirm(`Delete "${gs.name}"? This cannot be undone.`)) {
        router.delete(destroy.url({ grading_system: gs.uuid }));
    }
};
</script>
