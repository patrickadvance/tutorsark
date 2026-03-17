<template>
    <SchoolLayout container title="Classrooms" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Classrooms</h2>
                <p class="text-muted-foreground">Manage physical classrooms and their assignments</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Classroom
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex items-center gap-2">
            <Input v-model="filters.search" placeholder="Search classrooms..." class="w-full sm:max-w-sm" @input="search" />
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
                            <TableHead>Location</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('capacity')" class="h-auto p-0 font-semibold">
                                    Capacity <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="rooms.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                No classrooms found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="room in rooms.data" :key="room.uuid">
                            <TableCell class="font-medium">{{ room.name }}</TableCell>
                            <TableCell><Badge variant="outline">{{ room.code }}</Badge></TableCell>
                            <TableCell class="text-muted-foreground">{{ room.location || '—' }}</TableCell>
                            <TableCell>
                                <Badge v-if="room.capacity > 0" variant="outline">{{ room.capacity }}</Badge>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="edit.url({ class_room: room.uuid })">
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
                                            <DropdownMenuItem @click="deleteRoom(room)" class="text-red-600">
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
        <div v-if="rooms.total > rooms.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ rooms.from }}–{{ rooms.to }} of {{ rooms.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="rooms.prev_page_url" :href="rooms.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="rooms.next_page_url" :href="rooms.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, create, edit, destroy } from '@/routes/school/class-management/class-rooms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit, MoreHorizontal, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ClassRoom {
    uuid: string;
    name: string;
    code: string;
    location?: string;
    capacity: number;
}

interface PaginatedRooms {
    data: ClassRoom[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    rooms: PaginatedRooms;
    filters: { search?: string; sort?: string; direction?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Classrooms', href: '/class-management/class-rooms' },
];

const filters = reactive({
    search:    props.filters?.search || '',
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
    router.get(index.url(), { ...filters }, { preserveState: true, replace: true });
};

const deleteRoom = (room: ClassRoom) => {
    if (!confirm(`Delete classroom "${room.name}"? This cannot be undone.`)) return;
    router.delete(destroy.url({ class_room: room.uuid }));
};
</script>
