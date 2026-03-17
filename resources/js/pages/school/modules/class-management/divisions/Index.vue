<template>
    <SchoolLayout container title="Divisions" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Divisions</h2>
                <p class="text-muted-foreground">Manage school divisions (e.g. Primary, Secondary)</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Division
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex items-center gap-2">
            <Input v-model="filters.search" placeholder="Search divisions..." class="w-full sm:max-w-sm" @input="search" />
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Button variant="ghost" @click="sort('name')" class="h-auto p-0 font-semibold">
                                    Name <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>Classes</TableHead>
                            <TableHead>Arms</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('order')" class="h-auto p-0 font-semibold">
                                    Order <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="divisions.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">
                                No divisions found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="division in divisions.data" :key="division.uuid">
                            <TableCell class="font-medium">{{ division.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ division.code }}</Badge>
                            </TableCell>
                            <TableCell class="max-w-[200px] truncate text-muted-foreground">
                                {{ division.description || '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ division.classes_count }}</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ division.arms_count }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ division.order }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="show.url({ division: division.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Link :href="edit.url({ division: division.uuid })">
                                        <Button variant="ghost" size="sm" title="Edit">
                                            <Edit class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem
                                                @click="deleteDivision(division)"
                                                class="text-red-600"
                                                :disabled="division.classes_count > 0"
                                            >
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
        <div v-if="divisions.total > divisions.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ divisions.from }}–{{ divisions.to }} of {{ divisions.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="divisions.prev_page_url" :href="divisions.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="divisions.next_page_url" :href="divisions.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, create, show, edit, destroy } from '@/routes/school/class-management/divisions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit, Eye, MoreHorizontal, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Division {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    order: number;
    classes_count: number;
    arms_count: number;
    created_at: string;
}

interface PaginatedDivisions {
    data: Division[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    divisions: PaginatedDivisions;
    filters: { search?: string; sort?: string; direction?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Divisions', href: '/class-management/divisions' },
];

const filters = reactive({
    search: props.filters?.search || '',
    sort: props.filters?.sort || 'order',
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
    router.get(index.url(), { ...filters }, { preserveState: true, replace: true });
};

const deleteDivision = (division: Division) => {
    if (!confirm(`Delete division "${division.name}"? This cannot be undone.`)) return;
    router.delete(destroy.url({ division: division.uuid }));
};
</script>
