<template>
    <SchoolLayout container :title="`${hostel.name} — Rooms`" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ hostel.name }} — Rooms</h2>
                <p class="text-muted-foreground">Manage rooms and student allocations for this hostel</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Room
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search room number, floor, or type..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Room</TableHead>
                            <TableHead>Floor</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Occupancy</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="rooms.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">No rooms found.</TableCell>
                        </TableRow>
                        <TableRow v-for="room in rooms.data" :key="room.uuid">
                            <TableCell>
                                <Link :href="allocationsIndex.url({ hostel: hostel.uuid, hostel_room: room.uuid })" class="font-medium hover:underline">
                                    {{ room.room_number }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ room.floor || '—' }}</TableCell>
                            <TableCell class="capitalize">{{ room.room_type }}</TableCell>
                            <TableCell>{{ room.occupants_count }} / {{ room.capacity }}</TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(room.status)?.variant ?? 'secondary') as any">
                                    {{ getStatusOption(room.status)?.label ?? room.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Allocations" as-child>
                                        <Link :href="allocationsIndex.url({ hostel: hostel.uuid, hostel_room: room.uuid })">
                                            <Users class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(room)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Change Status" @click="openStatus(room)">
                                        <RefreshCw class="h-4 w-4 text-blue-600" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="confirmDelete(room)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="rooms.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ rooms.from }} to {{ rooms.to }} of {{ rooms.total }} rooms
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!rooms.prev_page_url" @click="goToPage(rooms.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!rooms.next_page_url" @click="goToPage(rooms.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Room' : 'Add Room' }}</DialogTitle>
                <DialogDescription>Define a room within {{ hostel.name }}.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="room-number">Room Number <span class="text-destructive">*</span></Label>
                        <Input id="room-number" v-model="form.room_number" placeholder="A-101" />
                        <InputError :message="form.errors.room_number" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="room-floor">Floor</Label>
                        <Input id="room-floor" v-model="form.floor" placeholder="Ground Floor" />
                        <InputError :message="form.errors.floor" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="room-capacity">Capacity <span class="text-destructive">*</span></Label>
                        <Input id="room-capacity" v-model="form.capacity" type="number" min="1" />
                        <InputError :message="form.errors.capacity" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="room-type">Room Type <span class="text-destructive">*</span></Label>
                        <Input id="room-type" v-model="form.room_type" placeholder="Dormitory" />
                        <InputError :message="form.errors.room_type" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Create Room' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="statusRoom ? changeStatus.url({ hostel: hostel.uuid, hostel_room: statusRoom.uuid }) : ''"
        :current-status="statusRoom?.status ?? ''"
        :statuses="statuses"
        title="Change Room Status"
        :description="`Update the status for room <strong>${statusRoom?.room_number ?? ''}</strong>.`"
    />

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Room</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete room <strong>{{ deleteTarget?.room_number }}</strong>?
                    Existing allocation history will be preserved.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDelete">
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import InputError from '@/components/InputError.vue';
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
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as allocationsIndex } from '@/routes/school/hostel-management/allocations';
import { index as hostelsIndex, show as hostelShow } from '@/routes/school/hostel-management/hostels';
import { changeStatus, destroy, index, store, update } from '@/routes/school/hostel-management/hostel-rooms';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus, RefreshCw, Trash2, Users } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface RoomRow {
    uuid: string;
    room_number: string;
    floor?: string | null;
    capacity: number;
    room_type: string;
    status: string;
    occupants_count: number;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    hostel: { uuid: string; name: string };
    rooms: Paginated<RoomRow>;
    statuses: StatusOption[];
    allocationStatuses: StatusOption[];
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Hostels', href: hostelsIndex.url() },
    { title: props.hostel.name, href: hostelShow.url({ hostel: props.hostel.uuid }) },
    { title: 'Rooms', href: '#' },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get(index.url({ hostel: props.hostel.uuid }), filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get(index.url({ hostel: props.hostel.uuid }), { ...filters, page }, { preserveState: true });
};

const dialogOpen = ref(false);
const editing = ref<RoomRow | null>(null);
const statusDialogOpen = ref(false);
const statusRoom = ref<RoomRow | null>(null);

const form = useForm({
    room_number: '',
    floor: '',
    capacity: '',
    room_type: '',
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.room_number = '';
    form.floor = '';
    form.capacity = '';
    form.room_type = '';
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (room: RoomRow) => {
    editing.value = room;
    form.room_number = room.room_number;
    form.floor = room.floor || '';
    form.capacity = String(room.capacity);
    form.room_type = room.room_type;
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            resetForm();
            editing.value = null;
        },
    };

    const data = {
        ...form.data(),
        capacity: form.capacity === '' ? 1 : Number(form.capacity),
        floor: form.floor || null,
    };

    if (editing.value) {
        form.transform(() => data).put(update.url({ hostel: props.hostel.uuid, hostel_room: editing.value!.uuid }), options);
        return;
    }

    form.transform(() => data).post(store.url({ hostel: props.hostel.uuid }), options);
};

const openStatus = (room: RoomRow) => {
    statusRoom.value = room;
    statusDialogOpen.value = true;
};

const deleteDialogOpen = ref(false);
const deleteTarget = ref<RoomRow | null>(null);

const confirmDelete = (room: RoomRow) => {
    deleteTarget.value = room;
    deleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(destroy.url({ hostel: props.hostel.uuid, hostel_room: deleteTarget.value.uuid }), {
        preserveScroll: true,
        onFinish: () => { deleteDialogOpen.value = false; },
    });
};

const getStatusOption = (value: string) => props.statuses.find((s) => s.value === value);
</script>
