<template>
    <SchoolLayout container title="Classrooms" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Classrooms</h2>
                <p class="text-muted-foreground">Manage physical classrooms and their assignments</p>
            </div>
                <Button @click="openCreate">
                    <Plus class="mr-2 h-4 w-4" />
                    New Classroom
                </Button>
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
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="rooms.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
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
                            <TableCell>
                                <Badge :variant="statusVariant(room.status)">{{ statusLabel(room.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(room)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="openStatusDialog(room)">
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

        <ClassRoomFormDialog
            v-model:open="dialogOpen"
            :room="editingRoom"
            :max-capacity="maxCapacity"
        />

        <ChangeStatusDialog
            v-model:open="statusDialogOpen"
            :submit-url="changeStatus.url({ class_room: statusRoom?.uuid ?? '' })"
            :current-status="statusRoom?.status ?? ''"
            :statuses="statuses"
            title="Change Classroom Status"
            :description="`Update the status for <strong>${statusRoom?.name ?? 'this classroom'}</strong>.`"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, changeStatus } from '@/routes/school/class-management/class-rooms';
import ClassRoomFormDialog from './partials/ClassRoomFormDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Edit, MoreHorizontal, Plus, RefreshCw } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ClassRoom {
    uuid: string;
    name: string;
    code: string;
    location?: string;
    capacity: number;
    status: string;
    is_active: boolean;
}

interface StatusOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    destructive: boolean;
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
    statuses: StatusOption[];
    maxCapacity: number;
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

const dialogOpen  = ref(false);
const editingRoom = ref<ClassRoom | null>(null);

const openCreate = () => {
    editingRoom.value = null;
    dialogOpen.value  = true;
};

const openEdit = (room: ClassRoom) => {
    editingRoom.value = room;
    dialogOpen.value  = true;
};

// ─── Status change ─────────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusRoom       = ref<ClassRoom | null>(null);

const openStatusDialog = (room: ClassRoom) => {
    statusRoom.value       = room;
    statusDialogOpen.value = true;
};

const statusVariant = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return (s?.variant ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
};

const statusLabel = (status: string) => {
    return props.statuses.find(s => s.value === status)?.label ?? status;
};
</script>
