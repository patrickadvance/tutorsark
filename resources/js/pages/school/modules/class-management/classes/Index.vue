<template>
    <SchoolLayout container title="Classes" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">School Classes</h2>
                <p class="text-muted-foreground">Manage all classes across divisions</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Class
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search classes..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.division" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[200px]">
                    <SelectValue placeholder="Filter by division" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Divisions</SelectItem>
                    <SelectItem v-for="div in divisions" :key="div.id" :value="String(div.id)">
                        {{ div.name }}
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
                                    Name <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Division</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('level')" class="h-auto p-0 font-semibold">
                                    Level <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Arms</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="classes.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No classes found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="cls in classes.data" :key="cls.uuid">
                            <TableCell class="font-medium">{{ cls.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ cls.code }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.division?.name || '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.level }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ cls.arms_count }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="show.url({ school_class: cls.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Link :href="edit.url({ school_class: cls.uuid })">
                                        <Button variant="ghost" size="sm" title="Edit">
                                            <Edit2 class="h-4 w-4" />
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
                                                @click="deleteClass(cls)"
                                                class="text-red-600"
                                                :disabled="cls.arms_count > 0"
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
        <div v-if="classes.total > classes.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ classes.from }}–{{ classes.to }} of {{ classes.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="classes.prev_page_url" :href="classes.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="classes.next_page_url" :href="classes.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, create, show, edit, destroy } from '@/routes/school/class-management/school-classes';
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

interface Division {
    id: number;
    name: string;
}

interface SchoolClass {
    uuid: string;
    name: string;
    code: string;
    level: number;
    arms_count: number;
    division?: Division;
}

interface PaginatedClasses {
    data: SchoolClass[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    classes: PaginatedClasses;
    divisions: Division[];
    filters: { search?: string; division?: string; sort?: string; direction?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Classes', href: '/class-management/school-classes' },
];

const props = defineProps<Props>();

const filters = reactive({
    search:    props.filters?.search || '',
    division:  props.filters?.division || 'all',
    sort:      props.filters?.sort || 'level',
    direction: props.filters?.direction || 'asc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};

const filter = () => applyFilters();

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

const deleteClass = (cls: SchoolClass) => {
    if (!confirm(`Delete class "${cls.name}"? This cannot be undone.`)) return;
    router.delete(destroy.url({ school_class: cls.uuid }));
};
</script>
