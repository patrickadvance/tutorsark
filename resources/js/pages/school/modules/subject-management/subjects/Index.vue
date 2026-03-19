<template>
    <SchoolLayout container title="Subjects" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Subjects</h2>
                <p class="text-muted-foreground">Manage all subjects offered at this school</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Subject
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search subjects..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.type" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-44">
                    <SelectValue placeholder="Filter by type" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in types" :key="t" :value="t">
                        {{ capitalize(t) }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="filter">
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
                            <TableHead>Code</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="subjects.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No subjects found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="subject in subjects.data" :key="subject.uuid">
                            <TableCell class="font-medium">{{ subject.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ subject.code }}</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="typeBadgeVariant(subject.type)">
                                    {{ capitalize(subject.type) }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="subject.is_active ? 'default' : 'secondary'">
                                    {{ subject.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden max-w-xs truncate text-muted-foreground md:table-cell">
                                {{ subject.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="show.url({ subject: subject.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Link :href="edit.url({ subject: subject.uuid })">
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
                                            <DropdownMenuItem class="text-red-600" @click="deleteSubject(subject)">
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
        <div v-if="subjects.total > subjects.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ subjects.from }}–{{ subjects.to }} of {{ subjects.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="subjects.prev_page_url" :href="subjects.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="subjects.next_page_url" :href="subjects.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, create, show, edit, destroy } from '@/routes/school/subject-management/subjects';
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

interface Subject {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    type: string;
    is_active: boolean;
}

interface PaginatedSubjects {
    data: Subject[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    subjects: PaginatedSubjects;
    types: string[];
    filters: { search?: string; type?: string; status?: string; sort?: string; direction?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subjects', href: '/subject-management/subjects' },
];

const props = defineProps<Props>();

const filters = reactive({
    search:    props.filters?.search || '',
    type:      props.filters?.type || 'all',
    status:    props.filters?.status || 'all',
    sort:      props.filters?.sort || 'name',
    direction: props.filters?.direction || 'asc',
});

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const typeBadgeVariant = (type: string): 'default' | 'secondary' | 'outline' => {
    if (type === 'core') return 'default';
    if (type === 'elective') return 'secondary';
    return 'outline';
};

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

const deleteSubject = (subject: Subject) => {
    if (!confirm(`Delete subject "${subject.name}"? This cannot be undone.`)) return;
    router.delete(destroy.url({ subject: subject.uuid }));
};
</script>
